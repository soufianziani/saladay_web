<?php

namespace App\Console\Commands;

use App\Models\CashRegister;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ProvisionCashRegistersCommand extends Command
{
    protected $signature = 'saladay:provision-registers {--pins=* : Optional Name:6DigitPin pairs for non-interactive setup}';

    protected $description = 'Securely provision the 4 dedicated Saladay cash registers (Hack, Black, Attack, Brown) with 1-to-1 cashier accounts and unique 6-digit PINs.';

    public function handle(): int
    {
        $provided = [];
        foreach ((array) $this->option('pins') as $pair) {
            if (str_contains((string) $pair, ':')) {
                [$name, $pin] = explode(':', (string) $pair, 2);
                $provided[trim($name)] = trim($pin);
            }
        }

        $pinsByRegister = [];
        foreach (CashRegister::ALLOWED_NAMES as $regName) {
            $pin = $provided[$regName] ?? $this->secret("Enter unique 6-digit PIN for Caisse {$regName}");
            if (! is_string($pin) || ! preg_match('/^\d{6}$/', $pin)) {
                $this->error("Invalid PIN for {$regName}: must be exactly 6 numeric digits.");

                return self::FAILURE;
            }
            if (in_array($pin, $pinsByRegister, true)) {
                $this->error("Duplicate PIN detected for {$regName}: each register must have a unique 6-digit PIN.");

                return self::FAILURE;
            }
            $pinsByRegister[$regName] = $pin;
        }

        // Ensure no collision with existing active non-register users (e.g. Admin)
        $otherUsers = User::where('is_active', true)->whereNotNull('pin_hash')->get();
        foreach ($pinsByRegister as $regName => $pin) {
            foreach ($otherUsers as $existingUser) {
                if (Hash::check($pin, $existingUser->pin_hash) && $existingUser->role === User::ROLE_ADMIN) {
                    $this->error("PIN for {$regName} cannot match an Admin PIN.");

                    return self::FAILURE;
                }
            }
        }

        DB::transaction(function () use ($pinsByRegister) {
            foreach (CashRegister::ALLOWED_NAMES as $regName) {
                $slug = Str::slug($regName);
                $email = "caisse.{$slug}@saladay.local";

                $cashier = User::firstOrCreate(
                    ['email' => $email],
                    [
                        'name' => "Caissier {$regName}",
                        'password' => Hash::make(Str::random(32)),
                        'role' => User::ROLE_CASHIER,
                        'is_active' => true,
                        'locale' => User::DEFAULT_LOCALE,
                    ]
                );

                if ($cashier->role === User::ROLE_ADMIN) {
                    throw new \RuntimeException("Refusing to convert Admin account {$cashier->email} into a register cashier.");
                }

                $cashier->update([
                    'role' => User::ROLE_CASHIER,
                    'is_active' => true,
                    'pin_hash' => Hash::make($pinsByRegister[$regName]),
                ]);

                CashRegister::updateOrCreate(
                    ['name' => $regName],
                    [
                        'user_id' => $cashier->id,
                        'is_active' => true,
                    ]
                );
            }
        });

        $this->info('Provisioned 4 dedicated cash registers (Hack, Black, Attack, Brown) with 1-to-1 cashier accounts.');

        return self::SUCCESS;
    }
}
