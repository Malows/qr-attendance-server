<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class CreateAdminCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'admin:create 
                            {--email= : Email del administrador (opcional)}
                            {--password= : Contraseña del administrador (opcional)}
                            {--name= : Nombre del administrador (opcional)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Crea un usuario administrador si no existe ninguno en el sistema';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Verificar si ya existe un administrador
        $adminRole = Role::where('name', 'administrator')->where('guard_name', 'api')->first();
        
        if (!$adminRole) {
            $this->error('❌ El rol "administrator" no existe. Ejecuta primero: php artisan db:seed --class=RolePermissionSeeder');
            return Command::FAILURE;
        }

        $existingAdmins = User::role('administrator', 'api')->count();
        
        if ($existingAdmins > 0) {
            $this->info("✅ Ya existe(n) {$existingAdmins} administrador(es) en el sistema.");
            $this->info('No se creará un nuevo administrador.');
            return Command::SUCCESS;
        }

        $this->info('🔧 No se encontraron administradores. Creando nuevo administrador...');

        // Obtener datos del administrador
        $email = $this->option('email') ?: $this->ask('Email del administrador', 'admin@example.com');
        $name = $this->option('name') ?: $this->ask('Nombre del administrador', 'Administrator');
        
        // Verificar si el email ya existe
        if (User::where('email', $email)->exists()) {
            $this->error("❌ Ya existe un usuario con el email: {$email}");
            return Command::FAILURE;
        }

        // Generar o solicitar contraseña
        if ($this->option('password')) {
            $password = $this->option('password');
        } else {
            $password = $this->secret('Contraseña del administrador (mínimo 8 caracteres)');
            
            if (strlen($password) < 8) {
                $this->error('❌ La contraseña debe tener al menos 8 caracteres.');
                return Command::FAILURE;
            }
            
            $confirmPassword = $this->secret('Confirmar contraseña');
            
            if ($password !== $confirmPassword) {
                $this->error('❌ Las contraseñas no coinciden.');
                return Command::FAILURE;
            }
        }

        try {
            // Crear el usuario administrador
            $admin = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
                'force_password_change' => false,
            ]);

            // Asignar rol de administrador
            $adminRole = Role::where('name', 'administrator')->where('guard_name', 'api')->first();
            $admin->assignRole($adminRole);

            $this->info('');
            $this->info('🎉 ¡Administrador creado exitosamente!');
            $this->info('');
            $this->table(
                ['Campo', 'Valor'],
                [
                    ['ID', $admin->id],
                    ['Nombre', $admin->name],
                    ['Email', $admin->email],
                    ['Rol', 'Administrator'],
                    ['Permisos', $admin->getAllPermissions()->count() . ' permisos'],
                ]
            );
            $this->info('');
            $this->info('✅ El administrador puede acceder al sistema con estas credenciales.');

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $this->error('❌ Error al crear el administrador: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
