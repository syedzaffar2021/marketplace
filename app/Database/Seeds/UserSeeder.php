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

        $userId = null;
        $existingUser = $db->table('users')
            ->where('username', $username)
            ->get()
            ->getRow();
        $existingIdentity = $db->table('auth_identities')
            ->where('type', 'email_password')
            ->where('secret', $email)
            ->get()
            ->getRow();

        if ($existingUser) {
            $userId = (int) $existingUser->id;
            echo "⏭️  Found existing developer user (ID: $userId)\n";
        } elseif ($existingIdentity) {
            $userId = (int) $existingIdentity->user_id;
            $db->table('users')
                ->where('id', $userId)
                ->update([
                    'username'   => $username,
                    'active'     => 1,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            echo "⏭️  Reusing existing email identity user (ID: $userId)\n";
        } else {
            $user = new User([
                'username' => $username,
                'active'   => 1,
            ]);

            if (! $users->insert($user)) {
                throw new \RuntimeException('Failed to create user: ' . json_encode($users->errors()));
            }

            $userId = (int) $users->getInsertID();
            echo "✅ Created new developer user (ID: $userId)\n";
        }

        $hasher = service('passwords');
        $hashedPassword = $hasher->hash($password);
        $timestamp = date('Y-m-d H:i:s');

        if ($existingIdentity) {
            $db->table('auth_identities')
                ->where('id', $existingIdentity->id)
                ->update([
                    'user_id'    => $userId,
                    'secret2'    => $hashedPassword,
                    'updated_at' => $timestamp,
                ]);
            echo "✅ Updated email identity for developer@mail.io\n";
        } else {
            $db->table('auth_identities')->insert([
                'user_id'    => $userId,
                'type'       => 'email_password',
                'secret'     => $email,
                'secret2'    => $hashedPassword,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
            echo "✅ Added email identity for developer@mail.io\n";
        }

        $user = $users->findById($userId);
        if ($user && ! $user->active) {
            $user->active = 1;
            $users->save($user);
            echo "✅ Activated developer user\n";
        }

        if ($user) {
            $groups = $user->getGroups();
            if (! in_array('superadmin', $groups)) {
                $user->addGroup('superadmin');
                echo "✅ Added developer to superadmin group\n";
            } else {
                echo "⏭️  Developer already in superadmin group\n";
            }
        }

        if ($db->tableExists('tenants') && $db->tableExists('user_tenants')) {
            $tenant = $db->table('tenants')->where('slug', 'default')->get()->getRowArray();

            if (! $tenant) {
                $db->table('tenants')->insert([
                    'name'       => 'Default Tenant',
                    'slug'       => 'default',
                    'is_active'  => 1,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);
                $tenant = ['id' => $db->insertID()];
            }

            $exists = $db->table('user_tenants')
                ->where('user_id', $userId)
                ->where('tenant_id', (int) $tenant['id'])
                ->countAllResults() > 0;

            if (! $exists) {
                $db->table('user_tenants')->insert([
                    'user_id'    => $userId,
                    'tenant_id'  => (int) $tenant['id'],
                    'is_owner'   => 1,
                    'created_at' => $timestamp,
                ]);
                echo "✅ Added developer to default tenant\n";
            }
        }
    }
}
