<?php

class User
{
    public function __construct(
        private int $id,
        private string $username,
        private string $rol = 'user'
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function getRol(): string
    {
        return $this->rol;
    }
}
