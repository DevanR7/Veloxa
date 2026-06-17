<?php

namespace App\Imports;

use App\Models\Client;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows; // <-- TAMBAHAN: Untuk abaikan baris kosong
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class ClientImport implements ToModel, WithHeadingRow, SkipsEmptyRows
{
    public function model(array $row)
    {
        $clientName = isset($row['client_name']) ? trim($row['client_name']) : '';

        // 1. SMART FILTER: Jika nama klien kosong, abaikan baris ini (Mencegah Klien "Hantu" / Random)
        if (empty($clientName)) {
            return null;
        }

        // Validasi format email
        $email = isset($row['email']) && filter_var(trim($row['email']), FILTER_VALIDATE_EMAIL)
            ? trim($row['email'])
            : null;

        $phone = isset($row['phone_number']) ? trim($row['phone_number']) : null;
        $address = isset($row['address']) ? trim($row['address']) : '-';
        $pic = isset($row['person_in_charge']) ? trim($row['person_in_charge']) : '-';

        // Auto extract phone dari address jika phone kosong
        if (empty($phone)) {
            if (preg_match('/\b08[0-9]{8,13}\b/', $address, $matches)) {
                $phone = $matches[0]; 
                $address = trim(str_replace($phone, '', $address)); 
            } else {
                $phone = '-';
            }
        }

        // 2. MENCEGAH DUPLIKASI
        // Cek berdasarkan Nama Klien (Case Insensitive agar lebih akurat, misal "Budi" = "BUDI")
        $client = Client::whereRaw('LOWER(client_name) = ?', strtolower($clientName))->first();
        
        // 3. MENCEGAH ERROR 500 (BENTROK EMAIL)
        // Jika email ada isinya, pastikan email tersebut tidak dipakai oleh klien LAIN di database
        if ($email) {
            $emailExists = Client::where('email', $email)
                ->when($client, function($query) use ($client) {
                    return $query->where('client_id', '!=', $client->client_id);
                })->exists();
            
            // Jika email sudah dipakai orang lain, kosongkan saja emailnya untuk baris ini agar import tidak gagal total
            if ($emailExists) {
                $email = null; 
            }
        }

        // 4. LOGIKA UPSERT (UPDATE OR INSERT)
        if ($client) {
            // JIKA KLIEN SUDAH ADA (UPDATE DATA LAMA DENGAN INFO EXCEL TERBARU)
            $client->update([
                'email'            => $email,
                'phone_number'     => $phone,
                'address'          => $address,
                'person_in_charge' => $pic,
            ]);
            
            // FIX BUG DUPLIKAT: Return null agar Maatwebsite/Excel TIDAK mencoba melakukan Insert ulang baris ini
            return null; 
        } 
        
        // JIKA KLIEN BELUM ADA (INSERT SEBAGAI DATA BARU)
        return new Client([
            'client_name'      => $clientName,
            'email'            => $email,
            'phone_number'     => $phone,
            'address'          => $address,
            'person_in_charge' => $pic,
            'password'         => Hash::make('12345678'), 
            'is_approved'      => false, 
            'google_id'        => null 
        ]);
    }
}
