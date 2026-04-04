<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Shield\Entities\User;

class UserSeeder extends Seeder
{
    public function run()
    {
        $users = model(UserModel::class);
        $db = db_connect();

        $email = 'developer@mail.io';
        $password = 'Password@123'; // Min 8 chars required
        $username = 'developer';

        // Clean up any existing developer user
        $userId = null;
        $existing = $db->table('users')
            ->where('username', $username)
            ->get()
            ->getRow();

        if ($existing) {
            $userId = $existing->id;
            // Delete all identities for this user
            $db->table('auth_identities')->where('user_id', $userId)->delete();
            echo "⏭️  Found existing developer user (ID: $userId), cleaned up identities\n";
        } else {
            // Create the user
            $user = new User([
                'username' => $username,
                'active'   => 1, // IMPORTANT: User must be active
            ]);

            if (! $users->insert($user)) {
                throw new \RuntimeException('Failed to create user: ' . json_encode($users->errors()));
            }
            
            $userId = $users->getInsertID();
            echo "✅ Created new developer user (ID: $userId)\n";
        }

        // Hash the password using Shield's hasher
        $hasher = service('passwords');
        $hashedPassword = $hasher->hash($password);
        
        // Add the email identity. For Shield >= 4.0, identity 'secret' is the email, 'secret2' is the hashed password.
        $db->table('auth_identities')->insert([
            'user_id'    => $userId,
            'type'       => 'email_password',
            'secret'     => $email,
            'secret2'    => $hashedPassword,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        
        echo "✅ Added email identity for developer@mail.io\n";

        // Activate the user if not already active
        $user = $users->findById($userId);
        if ($user && ! $user->active) {
            $user->active = 1;
            $users->save($user);
            echo "✅ Activated developer user\n";
        }

        // Ensure they're in superadmin group
        if ($user) {
            $groups = $user->getGroups();
            if (! in_array('superadmin', $groups)) {
                $user->addGroup('superadmin');
                echo "✅ Added developer to superadmin group\n";
            } else {
                echo "⏭️  Developer already in superadmin group\n";
            }
        }
    }
}
