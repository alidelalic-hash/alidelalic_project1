<?php

require_once __DIR__ . '/../dao/Database.php';

class FeatureService
{
    private $connection;

    public function __construct(?PDO $connection = null)
    {
        $this->connection = $connection === null ? Database::getConnection() : $connection;
    }

    public function setUserBanned($id, $banned)
    {
        $check = $this->connection->prepare('SELECT id FROM `users` WHERE `id` = :id LIMIT 1');
        $check->execute(['id' => $id]);
        if (!$check->fetch()) {
            return null;
        }
        $statement = $this->connection->prepare(
            'UPDATE `users` SET `is_banned` = :is_banned WHERE `id` = :id'
        );
        $statement->execute([
            'is_banned' => $banned ? 1 : 0,
            'id' => $id
        ]);
        return ['id' => (int) $id, 'is_banned' => (bool) $banned];
    }

    public function getProfile($id, array $actingUser)
    {
        $statement = $this->connection->prepare(
            'SELECT id, name, role, username, email, phone, avatar, bio, expertise, presence, is_banned, github_username
             FROM `users` WHERE `id` = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();
        if (!$user) {
            return null;
        }

        $profile = $this->profileShape($user);
        $isOwn = (int) $actingUser['id'] === (int) $user['id'];
        if (!$isOwn) {
            unset($profile['email']);
            unset($profile['phone']);
        }

        $profile['friends_count'] = $this->friendCount((int) $user['id']);
        $profile['created_cvs_count'] = $this->cvCount((int) $user['id']);
        $profile['posted_cvs_count'] = $this->postedCvCount((int) $user['id']);
        $profile['friendship'] = $this->friendshipFor((int) $actingUser['id'], (int) $user['id']);

        if (!$isOwn) {
            unset($profile['email']);
        } else {
            $profile['email'] = (string) $user['email'];
        }
        return $profile;
    }

    public function updateProfile(array $actingUser, array $data)
    {
        $allowed = ['name', 'username', 'bio', 'avatar', 'expertise', 'presence', 'github_username'];
        foreach (array_keys($data) as $key) {
            if (!in_array($key, $allowed, true)) {
                throw new InvalidArgumentException('Unknown profile field: ' . $key);
            }
        }
        if ($data === []) {
            throw new InvalidArgumentException('At least one profile field is required.');
        }

        if (isset($data['name'])) {
            $data['name'] = trim((string) $data['name']);
            if (mb_strlen($data['name'], 'UTF-8') < 2 || mb_strlen($data['name'], 'UTF-8') > 100) {
                throw new InvalidArgumentException('Name must be between 2 and 100 characters.');
            }
        }
        if (isset($data['username'])) {
            $data['username'] = trim((string) $data['username']);
            if (!preg_match('/^[A-Za-z0-9_.-]{2,50}$/', $data['username'])) {
                throw new InvalidArgumentException('Invalid username.');
            }
            $check = $this->connection->prepare(
                'SELECT id FROM `users` WHERE `username` = :username AND `id` <> :id LIMIT 1'
            );
            $check->execute(['username' => $data['username'], 'id' => $actingUser['id']]);
            if ($check->fetch()) {
                throw new InvalidArgumentException('This username is already in use.');
            }
        }
        if (isset($data['bio']) && mb_strlen((string) $data['bio'], 'UTF-8') > 500) {
            throw new InvalidArgumentException('Bio must be at most 500 characters.');
        }
        if (isset($data['avatar'])) {
            $this->validateAvatar($data['avatar']);
        }
        if (isset($data['expertise'])) {
            if (!is_array($data['expertise']) || count($data['expertise']) > 10) {
                throw new InvalidArgumentException('Expertise must contain at most 10 items.');
            }
            $expertise = [];
            foreach ($data['expertise'] as $item) {
                $item = trim((string) $item);
                if ($item === '' || mb_strlen($item, 'UTF-8') > 40) {
                    throw new InvalidArgumentException('Each expertise must contain 1 to 40 characters.');
                }
                $expertise[] = $item;
            }
            $data['expertise'] = json_encode(array_values($expertise), JSON_UNESCAPED_UNICODE);
        }
        if (isset($data['presence']) && !in_array($data['presence'], ['available', 'away', 'busy'], true)) {
            throw new InvalidArgumentException('Invalid presence.');
        }
        if (isset($data['github_username'])) {
            if ($data['github_username'] === null || $data['github_username'] === '') {
                $data['github_username'] = null;
            } else {
                $githubUsername = trim((string) $data['github_username']);
                if (!preg_match('/^[A-Za-z0-9](?:[A-Za-z0-9-]{0,37}[A-Za-z0-9])?$/', $githubUsername)) {
                    throw new InvalidArgumentException('Invalid GitHub username.');
                }
                $data['github_username'] = $githubUsername;
            }
        }

        $assignments = [];
        $parameters = ['id' => $actingUser['id']];
        foreach ($data as $key => $value) {
            $assignments[] = '`' . $key . '` = :' . $key;
            $parameters[$key] = $value;
        }
        $statement = $this->connection->prepare(
            'UPDATE `users` SET ' . implode(', ', $assignments) . ' WHERE `id` = :id'
        );
        $statement->execute($parameters);
        return $this->getProfile((int) $actingUser['id'], $actingUser);
    }

    public function searchUsers(array $actingUser, $query)
    {
        $query = trim((string) $query);
        if (strlen($query) < 2) {
            throw new InvalidArgumentException('Search query must contain at least 2 characters.');
        }
        $statement = $this->connection->prepare(
            'SELECT id, name, username, avatar FROM `users`
             WHERE (`name` LIKE :term OR `username` LIKE :term2)
             AND `is_banned` = 0
             AND `id` <> :acting_id
             ORDER BY `name` ASC LIMIT 20'
        );
        $like = '%' . $query . '%';
        $statement->execute([
            'term' => $like,
            'term2' => $like,
            'acting_id' => $actingUser['id']
        ]);
        return array_map([$this, 'authorShape'], $statement->fetchAll());
    }

    public function validateCvContent($content)
    {
        if ($content === null) {
            return null;
        }
        if (!is_array($content)) {
            throw new InvalidArgumentException('CV content must be a JSON object or null.');
        }
        $allowed = ['full_name', 'skills', 'birth_date', 'languages', 'education', 'hobbies', 'photo', 'background_colour', 'frame_colour', 'stickers'];
        foreach (array_keys($content) as $key) {
            if (!in_array($key, $allowed, true)) {
                throw new InvalidArgumentException('Unknown CV content field: ' . $key);
            }
        }
        if (isset($content['birth_date']) && $content['birth_date'] !== null
            && !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $content['birth_date'])) {
            throw new InvalidArgumentException('birth_date must use YYYY-MM-DD or null.');
        }
        foreach (['background_colour', 'frame_colour'] as $field) {
            if (isset($content[$field]) && !preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $content[$field])) {
                throw new InvalidArgumentException($field . ' must use #rrggbb.');
            }
        }
        if (isset($content['photo']) && $content['photo'] !== null) {
            $this->validatePhoto($content['photo']);
        }
        if (isset($content['languages']) && (!is_array($content['languages']) || count($content['languages']) > 50)) {
            throw new InvalidArgumentException('languages must be an array.');
        }
        if (isset($content['stickers'])) {
            if (!is_array($content['stickers']) || count($content['stickers']) > 100) {
                throw new InvalidArgumentException('stickers must be an array.');
            }
            foreach ($content['stickers'] as $sticker) {
                if (!is_array($sticker) || !isset($sticker['sticker'], $sticker['x'], $sticker['y'])) {
                    throw new InvalidArgumentException('Invalid sticker.');
                }
                if (!is_numeric($sticker['x']) || !is_numeric($sticker['y'])
                    || (float) $sticker['x'] < 0 || (float) $sticker['x'] > 100
                    || (float) $sticker['y'] < 0 || (float) $sticker['y'] > 100) {
                    throw new InvalidArgumentException('Sticker coordinates must be between 0 and 100.');
                }
            }
        }
        return $content;
    }

    private function validateCvName($name)
    {
        $length = mb_strlen(trim((string) $name), 'UTF-8');
        if ($length < 1 || $length > 100) {
            throw new InvalidArgumentException('CV name must be between 1 and 100 characters.');
        }
    }

    public function listCvs(array $actingUser, $scope)
    {
        $admin = ($actingUser['role'] ?? '') === 'admin';
        if ($scope === 'mine' || !$admin) {
            $statement = $this->connection->prepare(
                'SELECT c.*, u.name AS author_name, u.username AS author_username, u.avatar AS author_avatar, u.is_banned AS author_is_banned
                 FROM `CVs` c JOIN `users` u ON u.id = c.created_by_user_Id
                 WHERE c.created_by_user_Id = :id ORDER BY c.created_at DESC'
            );
            $statement->execute(['id' => $actingUser['id']]);
        } else {
            $statement = $this->connection->prepare(
                'SELECT c.*, u.name AS author_name, u.username AS author_username, u.avatar AS author_avatar
                 FROM `CVs` c JOIN `users` u ON u.id = c.created_by_user_Id
                 ORDER BY c.created_at DESC'
            );
            $statement->execute();
        }
        $rows = $statement->fetchAll();
        return array_map(function ($row) use ($actingUser) {
            return $this->cvShape($row, $actingUser);
        }, $rows);
    }

    public function getCv($id, array $actingUser)
    {
        $statement = $this->connection->prepare(
            'SELECT c.*, u.name AS author_name, u.username AS author_username, u.avatar AS author_avatar
             FROM `CVs` c JOIN `users` u ON u.id = c.created_by_user_Id
             WHERE c.id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        if (!$row || !$this->canReadCv($row, $actingUser)) {
            return null;
        }
        return $this->cvShape($row, $actingUser);
    }

    public function createCv(array $actingUser, array $data)
    {
        $required = ['name', 'status'];
        foreach ($required as $field) {
            if (!array_key_exists($field, $data) || $data[$field] === '') {
                throw new InvalidArgumentException('Missing required field: ' . $field);
            }
        }
        if (!in_array($data['status'], ['draft', 'completed', 'shared'], true)) {
            throw new InvalidArgumentException('Invalid CV status.');
        }
        $this->validateCvName($data['name']);
        $content = array_key_exists('content', $data)
            ? $this->validateCvContent($data['content'])
            : null;
        $tempId = isset($data['temp_id']) ? (int) $data['temp_id'] : null;
        $statement = $this->connection->prepare(
            'INSERT INTO `CVs` (`name`, `status`, `created_by_user_Id`, `temp_id`, `content`)
             VALUES (:name, :status, :owner, :temp_id, :content)'
        );
        $statement->execute([
            'name' => trim((string) $data['name']),
            'status' => $data['status'],
            'owner' => $actingUser['id'],
            'temp_id' => $tempId,
            'content' => $content === null ? null : json_encode($content, JSON_UNESCAPED_UNICODE)
        ]);
        return $this->getCv((int) $this->connection->lastInsertId(), $actingUser);
    }

    public function updateCv($id, array $actingUser, array $data)
    {
        $existing = $this->findCvRow($id);
        if (!$existing) {
            return null;
        }
        if (($actingUser['role'] ?? '') !== 'admin'
            && (int) $existing['created_by_user_Id'] !== (int) $actingUser['id']) {
            throw new RuntimeException('Forbidden', 403);
        }
        $allowed = ['name', 'status', 'temp_id', 'content'];
        foreach (array_keys($data) as $key) {
            if (!in_array($key, $allowed, true)) {
                throw new InvalidArgumentException('Unknown CV field: ' . $key);
            }
        }
        $assignments = [];
        $parameters = ['id' => $id];
        foreach ($data as $key => $value) {
            if ($key === 'content') {
                $value = $this->validateCvContent($value);
                $value = $value === null ? null : json_encode($value, JSON_UNESCAPED_UNICODE);
            }
            if ($key === 'status' && !in_array($value, ['draft', 'completed', 'shared'], true)) {
                throw new InvalidArgumentException('Invalid CV status.');
            }
            if ($key === 'name') {
                $this->validateCvName($value);
                $value = trim((string) $value);
            }
            if ($key === 'temp_id') {
                $value = $value === null ? null : (int) $value;
            }
            $assignments[] = '`' . $key . '` = :' . $key;
            $parameters[$key] = $value;
        }
        if (!$assignments) {
            throw new InvalidArgumentException('At least one CV field is required.');
        }
        $statement = $this->connection->prepare(
            'UPDATE `CVs` SET ' . implode(', ', $assignments) . ' WHERE `id` = :id'
        );
        $statement->execute($parameters);
        return $this->getCv($id, $actingUser);
    }

    public function deleteCv($id, array $actingUser)
    {
        $existing = $this->findCvRow($id);
        if (!$existing) {
            return false;
        }
        if (($actingUser['role'] ?? '') !== 'admin'
            && (int) $existing['created_by_user_Id'] !== (int) $actingUser['id']) {
            throw new RuntimeException('Forbidden', 403);
        }
        $statement = $this->connection->prepare('DELETE FROM `CVs` WHERE `id` = :id');
        $statement->execute(['id' => $id]);
        return $statement->rowCount() > 0;
    }

    public function publishCv($id, array $actingUser, array $data)
    {
        $existing = $this->findCvRow($id);
        if (!$existing) {
            return null;
        }
        if (!$this->canEditCv($existing, $actingUser)) {
            throw new RuntimeException('Forbidden', 403);
        }
        $title = isset($data['title']) ? trim((string) $data['title']) : (string) $existing['name'];
        $body = isset($data['body']) ? (string) $data['body'] : '';
        if ($title === '') {
            throw new InvalidArgumentException('Post title cannot be empty.');
        }
        $this->connection->beginTransaction();
        try {
            $findPost = $this->connection->prepare(
                'SELECT id FROM `posts` WHERE `cv_id` = :cv_id LIMIT 1'
            );
            $findPost->execute(['cv_id' => $id]);
            $post = $findPost->fetch();
            if ($post) {
                $update = $this->connection->prepare(
                    'UPDATE `posts` SET `title` = :title, `body` = :body,
                     `status` = :status, `user_id` = :owner
                     WHERE `id` = :post_id'
                );
                $update->execute([
                    'title' => $title,
                    'body' => $body,
                    'status' => 'published',
                    'owner' => $existing['created_by_user_Id'],
                    'post_id' => $post['id']
                ]);
                $postId = (int) $post['id'];
            } else {
                $insert = $this->connection->prepare(
                    'INSERT INTO `posts` (`title`, `body`, `user_id`, `status`, `cv_id`)
                     VALUES (:title, :body, :owner, :status, :cv_id)'
                );
                $insert->execute([
                    'title' => $title,
                    'body' => $body,
                    'owner' => $existing['created_by_user_Id'],
                    'status' => 'published',
                    'cv_id' => $id
                ]);
                $postId = (int) $this->connection->lastInsertId();
            }
            $updateCv = $this->connection->prepare(
                'UPDATE `CVs` SET `status` = :status WHERE `id` = :id'
            );
            $updateCv->execute(['status' => 'shared', 'id' => $id]);
            $this->connection->commit();
        } catch (Throwable $exception) {
            $this->connection->rollBack();
            throw $exception;
        }
        return $this->getPostDetail($postId, $actingUser);
    }

    public function unpublishCv($id, array $actingUser)
    {
        $existing = $this->findCvRow($id);
        if (!$existing) {
            return null;
        }
        if (!$this->canEditCv($existing, $actingUser)) {
            throw new RuntimeException('Forbidden', 403);
        }
        $this->connection->beginTransaction();
        try {
            $delete = $this->connection->prepare(
                'DELETE FROM `posts` WHERE `cv_id` = :cv_id'
            );
            $delete->execute(['cv_id' => $id]);
            $update = $this->connection->prepare(
                'UPDATE `CVs` SET `status` = :status WHERE `id` = :id'
            );
            $update->execute(['status' => 'completed', 'id' => $id]);
            $this->connection->commit();
        } catch (Throwable $exception) {
            $this->connection->rollBack();
            throw $exception;
        }
        return true;
    }

    public function getFeed(array $actingUser, $page, $authorId)
    {
        $page = max(1, (int) $page);
        $offset = ($page - 1) * 10;
        $sql = 'SELECT p.*, u.name AS author_name, u.username AS author_username, u.avatar AS author_avatar
                FROM `posts` p JOIN `users` u ON u.id = p.user_id
                WHERE p.status = :status AND u.is_banned = 0';
        $parameters = ['status' => 'published'];
        if ($authorId !== null) {
            $sql .= ' AND p.user_id = :author_id';
            $parameters['author_id'] = $authorId;
        }
        $sql .= ' ORDER BY p.created_at DESC LIMIT 10 OFFSET ' . $offset;
        $statement = $this->connection->prepare($sql);
        $statement->execute($parameters);
        $posts = $statement->fetchAll();
        $items = [];
        foreach ($posts as $post) {
            $items[] = $this->postShape($post, $actingUser);
        }

        $countSql = 'SELECT COUNT(*) AS total FROM `posts` p
                     JOIN `users` u ON u.id = p.user_id
                     WHERE p.status = :status AND u.is_banned = 0';
        $countParameters = ['status' => 'published'];
        if ($authorId !== null) {
            $countSql .= ' AND p.user_id = :author_id';
            $countParameters['author_id'] = $authorId;
        }
        $countStatement = $this->connection->prepare($countSql);
        $countStatement->execute($countParameters);
        $total = (int) $countStatement->fetch()['total'];
        return [
            'items' => $items,
            'has_more' => $offset + 10 < $total
        ];
    }

    public function getPostDetail($id, array $actingUser)
    {
        $statement = $this->connection->prepare(
            'SELECT p.*, u.name AS author_name, u.username AS author_username, u.avatar AS author_avatar
             FROM `posts` p JOIN `users` u ON u.id = p.user_id
             WHERE p.id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $post = $statement->fetch();
        if (!$post) {
            return null;
        }
        if ($post['status'] !== 'published'
            && (int) $post['user_id'] !== (int) $actingUser['id']
            && ($actingUser['role'] ?? '') !== 'admin') {
            return null;
        }
        return $this->postShape($post, $actingUser);
    }

    public function setReaction($postId, array $actingUser, $type)
    {
        $post = $this->getPostDetail($postId, $actingUser);
        if (!$post) {
            return null;
        }
        if ($type === null) {
            $statement = $this->connection->prepare(
                'DELETE FROM `post_reactions` WHERE `post_id` = :post_id AND `user_id` = :user_id'
            );
            $statement->execute(['post_id' => $postId, 'user_id' => $actingUser['id']]);
        } else {
            if (!in_array($type, ['like', 'dislike'], true)) {
                throw new InvalidArgumentException('Reaction type must be like or dislike.');
            }
            $statement = $this->connection->prepare(
                'INSERT INTO `post_reactions` (`post_id`, `user_id`, `type`)
                 VALUES (:post_id, :user_id, :type)
                 ON DUPLICATE KEY UPDATE `type` = VALUES(`type`)'
            );
            $statement->execute([
                'post_id' => $postId,
                'user_id' => $actingUser['id'],
                'type' => $type
            ]);
        }
        return $this->reactionCounts($postId, $actingUser['id']);
    }

    public function incrementDownload($postId, array $actingUser)
    {
        $post = $this->getPostDetail($postId, $actingUser);
        if (!$post) {
            return null;
        }
        $statement = $this->connection->prepare(
            'UPDATE `posts` SET `downloads` = `downloads` + 1 WHERE `id` = :id'
        );
        $statement->execute(['id' => $postId]);
        $count = $this->connection->prepare(
            'SELECT `downloads` FROM `posts` WHERE `id` = :id'
        );
        $count->execute(['id' => $postId]);
        $downloads = (int) $count->fetch()['downloads'];
        return ['downloads' => $downloads];
    }

    public function getComments($postId, array $actingUser)
    {
        $post = $this->getPostDetail($postId, $actingUser);
        if (!$post) {
            return null;
        }
        $statement = $this->connection->prepare(
            'SELECT c.*, u.name AS author_name, u.username AS author_username, u.avatar AS author_avatar,
                    p.user_id AS post_owner_id
             FROM `comments` c
             JOIN `users` u ON u.id = c.user_id
             JOIN `posts` p ON p.id = c.post_id
             WHERE c.post_id = :post_id
             ORDER BY c.created_at ASC, c.id ASC'
        );
        $statement->execute(['post_id' => $postId]);
        $comments = [];
        foreach ($statement->fetchAll() as $row) {
            $comments[] = [
                'id' => (int) $row['id'],
                'body' => (string) $row['body'],
                'created_at' => (string) $row['created_at'],
                'author' => $this->authorShape([
                    'id' => $row['user_id'],
                    'name' => $row['author_name'],
                    'username' => $row['author_username'],
                    'avatar' => $row['author_avatar']
                ]),
                'can_delete' => ($actingUser['role'] === 'admin')
                    || (int) $row['user_id'] === (int) $actingUser['id']
                    || (int) $row['post_owner_id'] === (int) $actingUser['id']
            ];
        }
        return $comments;
    }

    public function addComment($postId, array $actingUser, array $data)
    {
        $post = $this->getPostDetail($postId, $actingUser);
        if (!$post) {
            return null;
        }
        $body = trim((string) ($data['body'] ?? ''));
        if (strlen($body) < 1 || mb_strlen($body, 'UTF-8') > 500) {
            throw new InvalidArgumentException('Comment must contain 1 to 500 characters.');
        }
        $statement = $this->connection->prepare(
            'INSERT INTO `comments` (`post_id`, `user_id`, `body`) VALUES (:post_id, :user_id, :body)'
        );
        $statement->execute([
            'post_id' => $postId,
            'user_id' => $actingUser['id'],
            'body' => $body
        ]);
        $comments = $this->getComments($postId, $actingUser);
        foreach (array_reverse($comments) as $comment) {
            if ((int) $comment['id'] === (int) $this->connection->lastInsertId()) {
                return $comment;
            }
        }
        return $comments[count($comments) - 1] ?? null;
    }

    public function deleteComment($commentId, array $actingUser)
    {
        $statement = $this->connection->prepare(
            'SELECT c.*, p.user_id AS post_owner_id
             FROM `comments` c JOIN `posts` p ON p.id = c.post_id
             WHERE c.id = :id LIMIT 1'
        );
        $statement->execute(['id' => $commentId]);
        $comment = $statement->fetch();
        if (!$comment) {
            return false;
        }
        $canDelete = ($actingUser['role'] === 'admin')
            || (int) $comment['user_id'] === (int) $actingUser['id']
            || (int) $comment['post_owner_id'] === (int) $actingUser['id'];
        if (!$canDelete) {
            throw new RuntimeException('Forbidden', 403);
        }
        $delete = $this->connection->prepare('DELETE FROM `comments` WHERE `id` = :id');
        $delete->execute(['id' => $commentId]);
        return $delete->rowCount() > 0;
    }

    public function getFriends(array $actingUser)
    {
        $id = (int) $actingUser['id'];
        $statement = $this->connection->prepare(
            'SELECT f.*, u.id AS user_id, u.name, u.username, u.avatar
             FROM `friendships` f
             JOIN `users` u ON u.id = CASE
                WHEN f.user_Id_1 = :acting1 THEN f.user_Id_2
                ELSE f.user_Id_1
             END
             WHERE (f.user_Id_1 = :acting2 OR f.user_Id_2 = :acting3)
             ORDER BY f.relation_id DESC'
        );
        $statement->execute([
            'acting1' => $id,
            'acting2' => $id,
            'acting3' => $id
        ]);
        $friends = [];
        $incoming = [];
        $outgoing = [];
        foreach ($statement->fetchAll() as $row) {
            $item = [
                'relation_id' => (int) $row['relation_id'],
                'user' => $this->authorShape([
                    'id' => $row['user_id'],
                    'name' => $row['name'],
                    'username' => $row['username'],
                    'avatar' => $row['avatar']
                ])
            ];
            if ($row['status'] === 'accepted') {
                $friends[] = $item;
            } elseif ((int) $row['user_Id_2'] === $id) {
                $incoming[] = $item;
            } else {
                $outgoing[] = $item;
            }
        }
        return ['friends' => $friends, 'incoming' => $incoming, 'outgoing' => $outgoing];
    }

    public function addFriend(array $actingUser, $userId)
    {
        $userId = (int) $userId;
        if ($userId < 1 || $userId === (int) $actingUser['id']) {
            throw new InvalidArgumentException('Invalid friend user.');
        }
        $checkUser = $this->connection->prepare('SELECT id FROM `users` WHERE id = :id');
        $checkUser->execute(['id' => $userId]);
        if (!$checkUser->fetch()) {
            throw new InvalidArgumentException('User not found.');
        }
        $check = $this->connection->prepare(
            'SELECT relation_id, status FROM `friendships`
             WHERE (user_Id_1 = :a1 AND user_Id_2 = :b1)
                OR (user_Id_1 = :b2 AND user_Id_2 = :a2)
             LIMIT 1'
        );
        $check->execute([
            'a1' => $actingUser['id'],
            'b1' => $userId,
            'b2' => $userId,
            'a2' => $actingUser['id']
        ]);
        if ($check->fetch()) {
            throw new InvalidArgumentException('A friendship request already exists.');
        }
        $statement = $this->connection->prepare(
            'INSERT INTO `friendships` (`user_Id_1`, `user_Id_2`, `status`)
             VALUES (:a, :b, :status)'
        );
        $statement->execute([
            'a' => $actingUser['id'],
            'b' => $userId,
            'status' => 'pending'
        ]);
        return ['relation_id' => (int) $this->connection->lastInsertId()];
    }

    public function updateFriend($relationId, array $actingUser, array $data)
    {
        if (($data['status'] ?? '') !== 'accepted') {
            throw new InvalidArgumentException('Only accepted status is supported.');
        }
        $statement = $this->connection->prepare(
            'SELECT * FROM `friendships` WHERE `relation_id` = :id LIMIT 1'
        );
        $statement->execute(['id' => $relationId]);
        $friendship = $statement->fetch();
        if (!$friendship) {
            return null;
        }
        if ((int) $friendship['user_Id_2'] !== (int) $actingUser['id']) {
            throw new RuntimeException('Forbidden', 403);
        }
        $update = $this->connection->prepare(
            'UPDATE `friendships` SET `status` = :status WHERE `relation_id` = :id'
        );
        $update->execute(['status' => 'accepted', 'id' => $relationId]);
        return ['relation_id' => (int) $relationId];
    }

    public function deleteFriend($relationId, array $actingUser)
    {
        $statement = $this->connection->prepare(
            'SELECT * FROM `friendships` WHERE `relation_id` = :id LIMIT 1'
        );
        $statement->execute(['id' => $relationId]);
        $friendship = $statement->fetch();
        if (!$friendship) {
            return false;
        }
        $belongs = (int) $friendship['user_Id_1'] === (int) $actingUser['id']
            || (int) $friendship['user_Id_2'] === (int) $actingUser['id'];
        if (!$belongs) {
            throw new RuntimeException('Forbidden', 403);
        }
        $delete = $this->connection->prepare(
            'DELETE FROM `friendships` WHERE `relation_id` = :id'
        );
        $delete->execute(['id' => $relationId]);
        return $delete->rowCount() > 0;
    }

    public function shareCv($cvId, array $actingUser, $userId)
    {
        $cv = $this->findCvRow($cvId);
        if (!$cv) {
            return null;
        }
        if (!$this->canEditCv($cv, $actingUser)) {
            throw new RuntimeException('Forbidden', 403);
        }
        $friend = $this->friendshipAccepted((int) $actingUser['id'], (int) $userId);
        if (!$friend) {
            throw new InvalidArgumentException('CV can only be shared with an accepted friend.');
        }
        $statement = $this->connection->prepare(
            'INSERT IGNORE INTO `cv_shares` (`cv_id`, `user_id`) VALUES (:cv_id, :user_id)'
        );
        $statement->execute(['cv_id' => $cvId, 'user_id' => (int) $userId]);
        return ['shared' => true];
    }

    public function sharedCvs(array $actingUser)
    {
        $statement = $this->connection->prepare(
            'SELECT c.*, u.name AS author_name, u.username AS author_username, u.avatar AS author_avatar
             FROM `cv_shares` s
             JOIN `CVs` c ON c.id = s.cv_id
             JOIN `users` u ON u.id = c.created_by_user_Id
             WHERE s.user_id = :id ORDER BY c.updated_at DESC'
        );
        $statement->execute(['id' => $actingUser['id']]);
        return array_map(function ($row) use ($actingUser) {
            return $this->cvShape($row, $actingUser);
        }, array_values(array_filter($statement->fetchAll(), function ($row) use ($actingUser) {
            return $this->friendshipAccepted((int) $actingUser['id'], (int) $row['created_by_user_Id']);
        })));
    }

    public function getMessages(array $actingUser, $otherUserId)
    {
        $otherUserId = (int) $otherUserId;
        if (!$this->friendshipAccepted((int) $actingUser['id'], $otherUserId)) {
            throw new RuntimeException('Forbidden', 403);
        }
        $statement = $this->connection->prepare(
            'SELECT id, sender_id, recipient_id, body, created_at
             FROM `messages`
             WHERE (sender_id = :a1 AND recipient_id = :b1)
                OR (sender_id = :b2 AND recipient_id = :a2)
             ORDER BY created_at ASC, id ASC'
        );
        $statement->execute([
            'a1' => $actingUser['id'],
            'b1' => $otherUserId,
            'b2' => $otherUserId,
            'a2' => $actingUser['id']
        ]);
        return array_map(function ($row) {
            return [
                'id' => (int) $row['id'],
                'sender_id' => (int) $row['sender_id'],
                'recipient_id' => (int) $row['recipient_id'],
                'body' => (string) $row['body'],
                'created_at' => (string) $row['created_at']
            ];
        }, $statement->fetchAll());
    }

    public function sendMessage(array $actingUser, $recipientId, array $data)
    {
        $recipientId = (int) $recipientId;
        if (!$this->friendshipAccepted((int) $actingUser['id'], $recipientId)) {
            throw new RuntimeException('Forbidden', 403);
        }
        $body = trim((string) ($data['body'] ?? ''));
        if (strlen($body) < 1 || mb_strlen($body, 'UTF-8') > 500) {
            throw new InvalidArgumentException('Message must contain 1 to 500 characters.');
        }
        $statement = $this->connection->prepare(
            'INSERT INTO `messages` (`sender_id`, `recipient_id`, `body`)
             VALUES (:sender_id, :recipient_id, :body)'
        );
        $statement->execute([
            'sender_id' => $actingUser['id'],
            'recipient_id' => $recipientId,
            'body' => $body
        ]);
        $id = (int) $this->connection->lastInsertId();
        $select = $this->connection->prepare(
            'SELECT id, sender_id, recipient_id, body, created_at
             FROM `messages` WHERE `id` = :id LIMIT 1'
        );
        $select->execute(['id' => $id]);
        $row = $select->fetch();
        return [
            'id' => (int) $row['id'],
            'sender_id' => (int) $row['sender_id'],
            'recipient_id' => (int) $row['recipient_id'],
            'body' => (string) $row['body'],
            'created_at' => (string) $row['created_at']
        ];
    }

    public function createReport(array $actingUser, array $data)
    {
        $targetType = (string) ($data['target_type'] ?? '');
        $targetId = (int) ($data['target_id'] ?? 0);
        $reason = trim((string) ($data['reason'] ?? ''));
        if (!in_array($targetType, ['user', 'post', 'comment'], true) || $targetId < 1) {
            throw new InvalidArgumentException('Invalid report target.');
        }
        if (strlen($reason) < 1 || mb_strlen($reason, 'UTF-8') > 500) {
            throw new InvalidArgumentException('Reason must contain 1 to 500 characters.');
        }
        $statement = $this->connection->prepare(
            'INSERT INTO `reports` (`reporter_id`, `target_type`, `target_id`, `reason`)
             VALUES (:reporter_id, :target_type, :target_id, :reason)'
        );
        $statement->execute([
            'reporter_id' => $actingUser['id'],
            'target_type' => $targetType,
            'target_id' => $targetId,
            'reason' => $reason
        ]);
        return ['reported' => true];
    }

    private function profileShape(array $user)
    {
        $expertise = json_decode((string) ($user['expertise'] ?? '[]'), true);
        if (!is_array($expertise)) {
            $expertise = [];
        }
        return [
            'id' => (int) $user['id'],
            'name' => (string) $user['name'],
            'username' => (string) $user['username'],
            'role' => (string) $user['role'],
            'avatar' => $user['avatar'] ? (string) $user['avatar'] : null,
            'bio' => $user['bio'] ? (string) $user['bio'] : '',
            'expertise' => $expertise,
            'presence' => (string) ($user['presence'] ?? 'available'),
            'github_username' => $user['github_username'] ? (string) $user['github_username'] : null,
            'is_banned' => (int) ($user['is_banned'] ?? 0) === 1
        ];
    }

    private function authorShape(array $user)
    {
        return [
            'id' => (int) $user['id'],
            'name' => (string) $user['name'],
            'username' => (string) $user['username'],
            'avatar' => $user['avatar'] ? (string) $user['avatar'] : null
        ];
    }

    private function friendCount($id)
    {
        $statement = $this->connection->prepare(
            'SELECT COUNT(*) AS total FROM `friendships`
             WHERE `status` = :status
             AND (`user_Id_1` = :id1 OR `user_Id_2` = :id2)'
        );
        $statement->execute(['status' => 'accepted', 'id1' => $id, 'id2' => $id]);
        return (int) $statement->fetch()['total'];
    }

    private function cvCount($id)
    {
        $statement = $this->connection->prepare(
            'SELECT COUNT(*) AS total FROM `CVs` WHERE `created_by_user_Id` = :id'
        );
        $statement->execute(['id' => $id]);
        return (int) $statement->fetch()['total'];
    }

    private function postedCvCount($id)
    {
        $statement = $this->connection->prepare(
            'SELECT COUNT(*) AS total FROM `CVs` c
             WHERE c.created_by_user_Id = :id AND c.status = :status'
        );
        $statement->execute(['id' => $id, 'status' => 'shared']);
        return (int) $statement->fetch()['total'];
    }

    private function friendshipFor($actingId, $profileId)
    {
        if ($actingId === $profileId) {
            return null;
        }
        $statement = $this->connection->prepare(
            'SELECT * FROM `friendships`
             WHERE (`user_Id_1` = :a1 AND `user_Id_2` = :b1)
                OR (`user_Id_1` = :b2 AND `user_Id_2` = :a2)
             LIMIT 1'
        );
        $statement->execute([
            'a1' => $actingId,
            'b1' => $profileId,
            'b2' => $profileId,
            'a2' => $actingId
        ]);
        $friendship = $statement->fetch();
        if (!$friendship) {
            return null;
        }
        return [
            'relation_id' => (int) $friendship['relation_id'],
            'status' => (string) $friendship['status'],
            'direction' => (int) $friendship['user_Id_1'] === $actingId ? 'outgoing' : 'incoming'
        ];
    }

    private function validateAvatar($avatar)
    {
        if ($avatar === null || $avatar === '') {
            return;
        }
        if (!is_string($avatar) || strlen($avatar) > 400000
            || !preg_match('/^data:image\/(?:jpeg|png);base64,/i', $avatar)) {
            throw new InvalidArgumentException('Avatar must be a JPEG or PNG data URL under 400000 characters.');
        }
    }

    private function validatePhoto($photo)
    {
        if (!is_string($photo) || strlen($photo) > 400000
            || !preg_match('/^data:image\/(?:jpeg|png);base64,/i', $photo)) {
            throw new InvalidArgumentException('Photo must be a JPEG or PNG data URL under 400000 characters.');
        }
    }

    private function findCvRow($id)
    {
        $statement = $this->connection->prepare(
            'SELECT c.*, u.name AS author_name, u.username AS author_username, u.avatar AS author_avatar
             FROM `CVs` c JOIN `users` u ON u.id = c.created_by_user_Id
             WHERE c.id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row ?: null;
    }

    private function canEditCv(array $cv, array $actingUser)
    {
        return ($actingUser['role'] ?? '') === 'admin'
            || (int) $cv['created_by_user_Id'] === (int) $actingUser['id'];
    }

    private function canReadCv(array $cv, array $actingUser)
    {
        if ((int) ($cv['author_is_banned'] ?? 0) === 1
            && ($actingUser['role'] ?? '') !== 'admin'
            && (int) $cv['created_by_user_Id'] !== (int) $actingUser['id']) {
            return false;
        }
        if (($actingUser['role'] ?? '') === 'admin'
            || (int) $cv['created_by_user_Id'] === (int) $actingUser['id']) {
            return true;
        }
        $post = $this->connection->prepare(
            'SELECT id FROM `posts`
             WHERE `cv_id` = :cv_id AND `status` = :status LIMIT 1'
        );
        $post->execute(['cv_id' => $cv['id'], 'status' => 'published']);
        if ($post->fetch()) {
            return true;
        }
        $share = $this->connection->prepare(
            'SELECT 1 FROM `cv_shares` WHERE `cv_id` = :cv_id AND `user_id` = :user_id LIMIT 1'
        );
        $share->execute(['cv_id' => $cv['id'], 'user_id' => $actingUser['id']]);
        // A share only counts while the two users are still friends.
        return (bool) $share->fetch()
            && $this->friendshipAccepted((int) $actingUser['id'], (int) $cv['created_by_user_Id']);
    }

    private function friendshipAccepted($userId1, $userId2)
    {
        $statement = $this->connection->prepare(
            'SELECT relation_id FROM `friendships`
             WHERE `status` = :status
             AND ((`user_Id_1` = :a1 AND `user_Id_2` = :b1)
               OR (`user_Id_1` = :b2 AND `user_Id_2` = :a2))
             LIMIT 1'
        );
        $statement->execute([
            'status' => 'accepted',
            'a1' => $userId1,
            'b1' => $userId2,
            'b2' => $userId2,
            'a2' => $userId1
        ]);
        return (bool) $statement->fetch();
    }

    private function cvShape(array $row, array $actingUser)
    {
        $content = $row['content'] ? json_decode((string) $row['content'], true) : null;
        $postId = null;
        $check = $this->connection->prepare(
            'SELECT id FROM `posts` WHERE `cv_id` = :cv_id LIMIT 1'
        );
        $check->execute(['cv_id' => $row['id']]);
        $post = $check->fetch();
        if ($post) {
            $postId = (int) $post['id'];
        }
        return [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'status' => (string) $row['status'],
            'temp_id' => $row['temp_id'] ? (int) $row['temp_id'] : null,
            'created_at' => (string) $row['created_at'],
            'updated_at' => isset($row['updated_at']) ? (string) $row['updated_at'] : (string) $row['created_at'],
            'content' => is_array($content) ? $content : null,
            'author' => $this->authorShape([
                'id' => $row['created_by_user_Id'],
                'name' => $row['author_name'],
                'username' => $row['author_username'],
                'avatar' => $row['author_avatar']
            ]),
            'post_id' => $postId,
            'can_edit' => $this->canEditCv($row, $actingUser)
        ];
    }

    private function postShape(array $post, array $actingUser)
    {
        $postId = (int) $post['id'];
        $likes = $this->connection->prepare(
            'SELECT COUNT(*) AS total FROM `post_reactions` WHERE `post_id` = :id AND `type` = :type'
        );
        $likes->execute(['id' => $postId, 'type' => 'like']);
        $likeCount = (int) $likes->fetch()['total'];
        $dislikes = $this->connection->prepare(
            'SELECT COUNT(*) AS total FROM `post_reactions` WHERE `post_id` = :id AND `type` = :type'
        );
        $dislikes->execute(['id' => $postId, 'type' => 'dislike']);
        $dislikeCount = (int) $dislikes->fetch()['total'];
        $commentCount = $this->connection->prepare(
            'SELECT COUNT(*) AS total FROM `comments` WHERE `post_id` = :id'
        );
        $commentCount->execute(['id' => $postId]);
        $commentsCount = (int) $commentCount->fetch()['total'];
        $reaction = $this->connection->prepare(
            'SELECT `type` FROM `post_reactions`
             WHERE `post_id` = :post_id AND `user_id` = :user_id LIMIT 1'
        );
        $reaction->execute(['post_id' => $postId, 'user_id' => $actingUser['id']]);
        $myReactionRow = $reaction->fetch();

        $cv = null;
        if (!empty($post['cv_id'])) {
            $cvRow = $this->findCvRow((int) $post['cv_id']);
            if ($cvRow) {
                $cv = $this->cvShape($cvRow, $actingUser);
            }
        }
        return [
            'id' => $postId,
            'title' => (string) $post['title'],
            'body' => (string) ($post['body'] ?? ''),
            'status' => (string) $post['status'],
            'created_at' => (string) $post['created_at'],
            'author' => $this->authorShape([
                'id' => $post['user_id'],
                'name' => $post['author_name'],
                'username' => $post['author_username'],
                'avatar' => $post['author_avatar']
            ]),
            'cv' => $cv,
            'likes' => $likeCount,
            'dislikes' => $dislikeCount,
            'comments_count' => $commentsCount,
            'downloads' => (int) ($post['downloads'] ?? 0),
            'my_reaction' => $myReactionRow ? (string) $myReactionRow['type'] : null,
            'can_delete' => ($actingUser['role'] === 'admin')
                || (int) $post['user_id'] === (int) $actingUser['id']
        ];
    }

    private function reactionCounts($postId, $userId)
    {
        $likes = $this->connection->prepare(
            'SELECT COUNT(*) AS total FROM `post_reactions` WHERE `post_id` = :id AND `type` = :type'
        );
        $likes->execute(['id' => $postId, 'type' => 'like']);
        $dislikes = $this->connection->prepare(
            'SELECT COUNT(*) AS total FROM `post_reactions` WHERE `post_id` = :id AND `type` = :type'
        );
        $dislikes->execute(['id' => $postId, 'type' => 'dislike']);
        $reaction = $this->connection->prepare(
            'SELECT `type` FROM `post_reactions` WHERE `post_id` = :post_id AND `user_id` = :user_id LIMIT 1'
        );
        $reaction->execute(['post_id' => $postId, 'user_id' => $userId]);
        $row = $reaction->fetch();
        return [
            'likes' => (int) $likes->fetch()['total'],
            'dislikes' => (int) $dislikes->fetch()['total'],
            'my_reaction' => $row ? (string) $row['type'] : null
        ];
    }
}
