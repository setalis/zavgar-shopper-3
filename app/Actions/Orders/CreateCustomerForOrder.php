<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Shopper\Core\Events\Customers\CustomerRegistered;

final class CreateCustomerForOrder
{
    /**
     * @param  array{first_name: string, last_name: string, email: string, phone_number?: ?string}  $data
     */
    public function handle(array $data): User
    {
        $customer = DB::transaction(function () use ($data): User {
            $customer = User::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'phone_number' => $data['phone_number'] ?? null,
                'password' => Hash::make(Str::password()),
                'email_verified_at' => now(),
            ]);

            $customer->assignRole(config('shopper.admin.roles.user'));

            return $customer;
        });

        event(new CustomerRegistered($customer));

        return $customer;
    }
}
