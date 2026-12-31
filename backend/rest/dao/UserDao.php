<?php

require_once __DIR__ . '/BaseDao.php';

class UserDao extends BaseDao
{
    public function __construct(?PDO $connection = null)
    {
        parent::__construct(
            'users',
            'id',
            ['name', 'role', 'username', 'email', 'phone', 'password_hash', 'created_at', 'bio', 'avatar', 'expertise', 'presence'],
            $connection
        );
    }


    public function findByEmail($email)
    {
        $statement = $this->connection->prepare(
            'SELECT id, name, role, username, email, phone, password_hash, created_at,
                    bio, avatar, expertise, presence, is_banned, github_username
             FROM `users`
             WHERE `email` = :email
             LIMIT 1'
        );
        $statement->execute(['email' => strtolower(trim((string) $email))]);
        $record = $statement->fetch();

        return $record === false ? null : $record;
    }

    public function findByUsername($username)
    {
        $statement = $this->connection->prepare(
            'SELECT id, name, role, username, email, phone, password_hash, created_at,
                    bio, avatar, expertise, presence, is_banned, github_username
             FROM `users`
             WHERE `username` = :username
             LIMIT 1'
        );
        $statement->execute(['username' => trim((string) $username)]);
        $record = $statement->fetch();

        return $record === false ? null : $record;
    }
}
