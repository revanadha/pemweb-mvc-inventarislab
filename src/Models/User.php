<?php

namespace App\Models;

class User {
    public ?int $id;
    public string $name;
    public string $email;
    public string $password;
    public string $role;
    public ?string $created_at;

    public function __construct(array $data = []) {
        $this->id = isset($data['id']) ? (int)$data['id'] : null;
        $this->name = $data['name'] ?? '';
        $this->email = $data['email'] ?? '';
        $this->password = $data['password'] ?? '';
        $this->role = $data['role'] ?? 'mahasiswa';
        $this->created_at = $data['created_at'] ?? null;
    }

    public function toPublicArray(): array {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'created_at' => $this->created_at,
        ];
    }
}
