<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Models\UserModel;

/**
 * Usage: php spark user:create "Nama" email@example.com password123 admin
 * role defaults to 'viewer' if omitted.
 */
class UserCreateCommand extends BaseCommand
{
    protected $group       = 'User';
    protected $name        = 'user:create';
    protected $description = 'Create a login user (admin or viewer).';
    protected $usage       = 'user:create <name> <email> <password> [role=admin|viewer]';

    public function run(array $params)
    {
        [$name, $email, $password, $role] = array_pad($params, 4, null);
        $role ??= 'viewer';

        if ($name === null || $email === null || $password === null) {
            CLI::error('Usage: php spark user:create "<name>" <email> <password> [admin|viewer]');
            return;
        }

        if (!in_array($role, ['admin', 'viewer'], true)) {
            CLI::error("Role must be 'admin' or 'viewer', got: {$role}");
            return;
        }

        $model = new UserModel();

        if ($model->where('email', $email)->first() !== null) {
            CLI::error("A user with email {$email} already exists.");
            return;
        }

        $model->insert([
            'name'          => $name,
            'email'         => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role'          => $role,
            'active'        => 1,
        ]);

        CLI::write("User created: {$name} <{$email}> ({$role})", 'green');
    }
}
