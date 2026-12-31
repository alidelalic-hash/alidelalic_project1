<?php

require_once __DIR__ . '/BaseService.php';
require_once __DIR__ . '/../dao/UserDao.php';
require_once __DIR__ . '/../../middleware/JwtService.php';

class UserService extends BaseService
{
    public function __construct(?PDO $connection = null)
    {
        $this->dao = new UserDao($connection);
    }

    public function getAll()
    {
        $users = parent::getAll();
        return array_map(function ($user) {
            return $this->sanitizeUser($user);
        }, $users);
    }

    public function getById($id)
    {
        $user = parent::getById($id);
        return $user === null ? null : $this->sanitizeUser($user);
    }

    public function create(array $data)
    {
        $this->requireFields($data, ['name', 'role', 'username', 'email', 'phone', 'password']);
        $data = $this->prepareAccountFields($data, null);
        $data['created_at'] = date('Y-m-d');
        $user = parent::create($data);
        return $user === null ? null : $this->sanitizeUser($user);
    }

    public function update($id, array $data)
    {
        $data = $this->prepareAccountFields($data, $id);
        $user = parent::update($id, $data);
        return $user === null ? null : $this->sanitizeUser($user);
    }

    protected function validateCreate(array $data)
    {
        parent::validateCreate($data);
        $this->requireFields($data, ['name', 'role', 'username']);
        $this->validateFields($data);
    }

    protected function validateUpdate(array $data)
    {
        parent::validateUpdate($data);
        $this->validateFields($data);
    }

    private function validateFields(array $data)
    {
        if (isset($data['role']) && !in_array($data['role'], ['admin', 'member'], true)) {
            throw new InvalidArgumentException('Invalid role.');
        }
        if (isset($data['username']) && trim((string) $data['username']) === '') {
            throw new InvalidArgumentException('Username cannot be empty.');
        }
    }

    public function register(array $data)
    {
        $this->requireFields($data, ['name', 'email', 'phone', 'password']);

        $name = trim((string) $data['name']);
        $email = strtolower(trim((string) $data['email']));
        $phone = trim((string) $data['phone']);
        $password = (string) $data['password'];
        $username = isset($data['username']) ? trim((string) $data['username']) : '';

        if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 100) {
            throw new InvalidArgumentException('Name must be between 2 and 100 characters.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            throw new InvalidArgumentException('Enter a valid email address.');
        }
        $digitCount = strlen(preg_replace('/\D/', '', $phone));
        if (!preg_match('/^\+?[0-9\s().-]+$/', $phone) || $digitCount < 7 || $digitCount > 15) {
            throw new InvalidArgumentException('Enter a valid phone number.');
        }
        if (strlen($password) < 8 || strlen($password) > 128
            || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            throw new InvalidArgumentException('Password must contain 8 to 128 characters, a letter, and a number.');
        }
        if ($username === '') {
            $username = strtok($email, '@');
        }
        if (strlen($username) < 2 || strlen($username) > 50
            || !preg_match('/^[A-Za-z0-9_.-]+$/', $username)) {
            throw new InvalidArgumentException('Username must contain 2 to 50 letters, numbers, dots, underscores, or hyphens.');
        }

        if ($this->dao->findByEmail($email) !== null) {
            throw new InvalidArgumentException('An account with this email already exists.');
        }
        if ($this->dao->findByUsername($username) !== null) {
            throw new InvalidArgumentException('This username is already in use.');
        }

        $id = $this->dao->create([
            'name' => $name,
            'role' => 'member',
            'username' => $username,
            'email' => $email,
            'phone' => $phone,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'created_at' => date('Y-m-d'),
        ]);

        $safeUser = $this->sanitizeUser($this->dao->findById($id));
        return [
            'token' => JwtService::issue($safeUser),
            'user' => $safeUser,
        ];
    }

    public function login(array $data)
    {
        $this->requireFields($data, ['email', 'password']);
        $email = strtolower(trim((string) $data['email']));
        $password = (string) $data['password'];
        $user = $this->dao->findByEmail($email);

        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            throw new InvalidArgumentException('Invalid email or password.');
        }
        if ((int) ($user['is_banned'] ?? 0) === 1) {
            throw new RuntimeException('Account suspended.', 403);
        }

        $safeUser = $this->sanitizeUser($user);
        return [
            'token' => JwtService::issue($safeUser),
            'user' => $safeUser,
        ];
    }

    public function loginWithGitHub(array $profile)
    {
        $email = strtolower(trim((string) ($profile['email'] ?? '')));
        $name = trim((string) ($profile['name'] ?? $profile['login'] ?? ''));
        $login = trim((string) ($profile['login'] ?? ''));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('GitHub did not provide a verified email address.');
        }
        if ($name === '' || $login === '') {
            throw new InvalidArgumentException('GitHub profile is missing required account fields.');
        }

        $user = $this->dao->findByEmail($email);
        if ($user !== null && (int) ($user['is_banned'] ?? 0) === 1) {
            throw new RuntimeException('Account suspended.', 403);
        }
        if ($user === null) {
            $baseUsername = preg_replace('/[^A-Za-z0-9_.-]/', '-', strtolower($login));
            $baseUsername = trim((string) $baseUsername, '-');
            if (strlen($baseUsername) < 2) {
                $baseUsername = 'github_' . substr(md5($email), 0, 8);
            }
            $username = substr($baseUsername, 0, 50);
            $suffix = 1;
            while ($this->dao->findByUsername($username) !== null) {
                $suffixText = '-' . $suffix++;
                $username = substr($baseUsername, 0, 50 - strlen($suffixText)) . $suffixText;
            }

            $id = $this->dao->create([
                'name' => substr($name, 0, 100),
                'role' => 'member',
                'username' => $username,
                'email' => $email,
                'phone' => '',
                'password_hash' => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
                'created_at' => date('Y-m-d'),
            ]);
            $user = $this->dao->findById($id);
        }

        $safeUser = $this->sanitizeUser($user);
        return [
            'token' => JwtService::issue($safeUser),
            'user' => $safeUser,
        ];
    }

    public function logout()
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    // Hashes a plain password and rejects invalid or duplicate account details.
    private function prepareAccountFields(array $data, $id)
    {
        if (array_key_exists('password', $data)) {
            $password = (string) $data['password'];
            if (strlen($password) < 8 || strlen($password) > 128
                || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
                throw new InvalidArgumentException('Password must contain 8 to 128 characters, a letter, and a number.');
            }
            $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            unset($data['password']);
        }
        if (isset($data['email'])) {
            $data['email'] = strtolower(trim((string) $data['email']));
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Enter a valid email address.');
            }
            $other = $this->dao->findByEmail($data['email']);
            if ($other !== null && (int) $other['id'] !== (int) $id) {
                throw new InvalidArgumentException('This email is already in use.');
            }
        }
        if (isset($data['username'])) {
            $other = $this->dao->findByUsername($data['username']);
            if ($other !== null && (int) $other['id'] !== (int) $id) {
                throw new InvalidArgumentException('This username is already in use.');
            }
        }
        return $data;
    }

    private function sanitizeUser(array $user)
    {
        unset($user['password_hash']);
        return $user;
    }
}
