<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DummyEmployeesSeeder extends Seeder
{
    public function run(): void
    {
        $passwordHash = Hash::make('Password123!');

        $departmentsData = [
            'Human Resources',
            'Finance & Accounting',
            'Operations',
            'IT & Systems',
            'Marketing & Commercial',
            'Legal & Compliance',
            'Procurement & Logistics',
            'Customer Experience',
        ];

        $positionsData = [
            ['name' => 'Staff', 'level' => 1],
            ['name' => 'Senior Staff', 'level' => 2],
            ['name' => 'Supervisor', 'level' => 3],
            ['name' => 'Assistant Manager', 'level' => 4],
            ['name' => 'Manager', 'level' => 5],
        ];

        $firstNames = [
            'Rangga', 'Putri', 'Bima', 'Nadia', 'Fajar', 'Ayu', 'Dimas', 'Salsa',
            'Rizky', 'Dina', 'Bagus', 'Citra', 'Hendra', 'Laras', 'Yoga', 'Intan',
            'Bayu', 'Tari', 'Galih', 'Maya', 'Agung', 'Wulan', 'Arif', 'Rani',
        ];

        $lastNames = [
            'Pratama', 'Saputra', 'Wijaya', 'Kusuma', 'Nugroho', 'Lestari',
            'Hidayat', 'Rahmawati', 'Setiawan', 'Utami', 'Santoso', 'Maulana',
            'Purnama', 'Sari', 'Permana', 'Fadilah', 'Wibowo', 'Anggraini',
        ];

        // 1. Pastikan master departments terisi
        $deptTable = (new Department)->getTable();
        $deptNameCol = Schema::hasColumn($deptTable, 'department_name') ? 'department_name' : 'name';

        $departmentIds = [];
        foreach ($departmentsData as $deptName) {
            $dept = Department::query()->firstOrCreate([$deptNameCol => $deptName]);
            $departmentIds[] = $dept->id;
        }

        // 2. Pastikan master positions terisi
        $posTable = (new Position)->getTable();
        $posNameCol = Schema::hasColumn($posTable, 'position_name') ? 'position_name' : 'name';
        $hasPosLevel = Schema::hasColumn($posTable, 'level');

        $positionIds = [];
        foreach ($positionsData as $posItem) {
            $attrs = [$posNameCol => $posItem['name']];
            $values = $hasPosLevel ? ['level' => $posItem['level']] : [];
            $pos = Position::query()->firstOrCreate($attrs, $values);
            $positionIds[] = $pos->id;
        }

        // Cek kolom opsional pada users & employees
        $userTable = (new User)->getTable();
        $hasRoleId = Schema::hasColumn($userTable, 'role_id');
        $hasIsActiveUser = Schema::hasColumn($userTable, 'is_active');
        $hasStatusUser = Schema::hasColumn($userTable, 'status');
        $hasLocale = Schema::hasColumn($userTable, 'locale');
        $hasTheme = Schema::hasColumn($userTable, 'theme');
        $hasTextSize = Schema::hasColumn($userTable, 'text_size');

        $defaultRoleId = ($hasRoleId && Schema::hasTable('roles'))
            ? (DB::table('roles')->where('role_name', 'employee')->value('id')
                ?? DB::table('roles')->orderBy('id')->value('id'))
            : null;

        $empTable = (new Employee)->getTable();
        $hasEmpUserId = Schema::hasColumn($empTable, 'user_id');
        $hasEmpSupervisorId = Schema::hasColumn($empTable, 'supervisor_id');
        $hasEmpJoinDate = Schema::hasColumn($empTable, 'join_date');
        $hasEmpIsActive = Schema::hasColumn($empTable, 'is_active');

        $now = now();
        $batchSize = 200;
        $userRows = [];
        $employeeRows = [];

        for ($i = 1; $i <= 1000; $i++) {
            $first = $firstNames[($i - 1) % count($firstNames)];
            $last = $lastNames[(int) floor(($i - 1) / count($firstNames)) % count($lastNames)];
            $fullName = "{$first} {$last} {$i}";
            $email = sprintf('karyawan%04d@talentrank.test', $i);
            $nik = sprintf('EMP%05d', $i);

            $deptId = $departmentIds[($i - 1) % count($departmentIds)];
            $posId = $positionIds[(int) floor(($i - 1) / count($departmentIds)) % count($positionIds)];

            $userRow = [
                'name' => $fullName,
                'email' => $email,
                'email_verified_at' => $now,
                'password' => $passwordHash,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if ($hasRoleId && $defaultRoleId) {
                $userRow['role_id'] = $defaultRoleId;
            }
            if ($hasIsActiveUser) {
                $userRow['is_active'] = 1;
            }
            if ($hasStatusUser) {
                $userRow['status'] = 'active';
            }
            if ($hasLocale) {
                $userRow['locale'] = 'id';
            }
            if ($hasTheme) {
                $userRow['theme'] = 'light';
            }
            if ($hasTextSize) {
                $userRow['text_size'] = 'medium';
            }

            $userRows[] = $userRow;

            $empRow = [
                'nik' => $nik,
                'name' => $fullName,
                'department_id' => $deptId,
                'position_id' => $posId,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if ($hasEmpJoinDate) {
                $empRow['join_date'] = $now->copy()->subMonths(($i % 48) + 3)->toDateString();
            }
            if ($hasEmpIsActive) {
                $empRow['is_active'] = 1;
            }
            if ($hasEmpSupervisorId) {
                $empRow['supervisor_id'] = null;
            }

            $employeeRows[$email] = $empRow;

            if (count($userRows) === $batchSize || $i === 1000) {
                User::query()->upsert(
                    $userRows,
                    ['email'],
                    array_values(array_diff(array_keys($userRow), ['email', 'created_at']))
                );

                $usersByEmail = User::query()
                    ->whereIn('email', array_keys($employeeRows))
                    ->pluck('id', 'email');

                $batchEmpToInsert = [];
                foreach ($employeeRows as $emailKey => $empData) {
                    if ($hasEmpUserId && isset($usersByEmail[$emailKey])) {
                        $empData['user_id'] = $usersByEmail[$emailKey];
                    }
                    $batchEmpToInsert[] = $empData;
                }

                Employee::query()->upsert(
                    $batchEmpToInsert,
                    ['nik'],
                    array_values(array_diff(array_keys($batchEmpToInsert[0]), ['nik', 'created_at']))
                );

                $userRows = [];
                $employeeRows = [];
            }
        }
    }
}