<?php

namespace App\Imports;

use App\Models\Client;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows; // <-- TAMBAHAN: Untuk abaikan baris kosong
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class ClientImport implements ToModel, WithHeadingRow, SkipsEmptyRows
{
    public function model(array $row): ?Model
    {
        $clientName = $row['client_name'] ?? $row['nama_klien'] ?? $row['nama_perusahaan'] ?? null;
        $clientName = trim((string) $clientName);

        // 1. SMART FILTER: Jika nama klien kosong, abaikan baris ini (Mencegah Klien "Hantu" / Random)
        if (empty($clientName)) {
            return null;
        }

        // Validasi format email (tetap null jika kosong atau tidak valid)
        $rawEmail = $row['email'] ?? $row['email_klien'] ?? null;
        $email = $rawEmail && filter_var(trim((string) $rawEmail), FILTER_VALIDATE_EMAIL)
            ? trim((string) $rawEmail)
            : null;

        // Parse phone numbers
        $phoneNumbers = $this->parsePhoneNumbers($row);

        // Ambil field lainnya tanpa memasukkan nilai dummy '-'
        $address = $this->parseStringField($row, ['address', 'alamat', 'alamat_klien']);
        $pic = $this->parseStringField($row, ['person_in_charge', 'pic', 'penanggung_jawab', 'nama_pic']);
        $nik = $this->parseStringField($row, ['nik', 'no_nik', 'nik_kependudukan']);
        $npwp = $this->parseStringField($row, ['npwp', 'no_npwp']);

        // Plafon kredit
        $rawCreditLimit = $row['credit_limit'] ?? $row['limit_kredit'] ?? $row['plafon_kredit'] ?? null;
        $creditLimit = is_numeric($rawCreditLimit) ? (float) $rawCreditLimit : 0;
        $hasCreditLimit = $creditLimit > 0;

        // 2. IDENTIFIKASI KLIEN (UPDATE ATAU INSERT)
        $client = Client::whereRaw('LOWER(client_name) = ?', strtolower($clientName))->first();
        
        // Cek Bentrok Email
        if ($email) {
            $emailExists = Client::where('email', $email)
                ->when($client, function($query) use ($client) {
                    return $query->where('client_id', '!=', $client->client_id);
                })->exists();
            
            if ($emailExists) {
                $email = null; 
            }
        }

        // 3. LOGIKA UPSERT (UPDATE OR INSERT)
        if ($client) {
            // UPDATE: Hanya update atribut yang terisi dari Excel, JANGAN menimpa data lama dengan null
            $updates = [];
            if ($email !== null) $updates['email'] = $email;
            if ($phoneNumbers !== null) $updates['phone_numbers'] = $phoneNumbers;
            if ($address !== null) $updates['address'] = $address;
            if ($pic !== null) $updates['person_in_charge'] = $pic;
            if ($nik !== null) $updates['nik'] = $nik;
            if ($npwp !== null) $updates['npwp'] = $npwp;
            if (isset($row['credit_limit']) || isset($row['limit_kredit'])) {
                $updates['credit_limit'] = $creditLimit;
                $updates['has_credit_limit'] = $hasCreditLimit;
            }

            if (!empty($updates)) {
                $client->update($updates);
            }
            
            return $client; 
        } 
        
        // INSERT KLIEN BARU
        $user = \Illuminate\Support\Facades\Auth::user();
        
        $rawBranchId = $row['branch_id'] ?? $row['id_cabang'] ?? $row['cabang'] ?? null;
        $branchId = null;
        if (!empty($rawBranchId) && is_numeric($rawBranchId)) {
            if (\App\Models\Branch::find($rawBranchId)) {
                $branchId = $rawBranchId;
            }
        }
        
        if (!$branchId) {
            $branchId = $user && $user->branch_id ? $user->branch_id : (\App\Models\Branch::where('is_hq', true)->first()->id ?? null);
        }

        $newClient = Client::create([
            'client_name'          => $clientName,
            'email'                => $email,
            'phone_numbers'        => $phoneNumbers,
            'address'              => $address,
            'person_in_charge'     => $pic,
            'nik'                  => $nik,
            'npwp'                 => $npwp,
            'branch_id'            => $branchId,
            'is_approved'          => false,
            'has_credit_limit'     => $hasCreditLimit,
            'credit_limit'         => $creditLimit,
            'show_deposit_balance' => true,
            'allow_deposit_usage'  => true,
        ]);

        return $newClient;
    }

    /**
     * Parse array of phone numbers dari berbagai kemungkinan nama kolom.
     */
    private function parsePhoneNumbers(array $row): ?array
    {
        $rawPhone = $row['phone_numbers'] ?? $row['phone_number'] ?? $row['telepon'] ?? $row['no_telepon'] ?? $row['no_telp'] ?? $row['no_hp'] ?? $row['phone'] ?? $row['kontak'] ?? null;

        if ($rawPhone === null || trim((string)$rawPhone) === '' || trim((string)$rawPhone) === '-') {
            return null;
        }

        $rawString = is_array($rawPhone) ? implode(',', $rawPhone) : (string) $rawPhone;
        $parts = preg_split('/[,\/;|\n\r]+/', $rawString);

        $cleaned = [];
        foreach ($parts as $part) {
            $trimmed = trim($part);
            if ($trimmed !== '' && $trimmed !== '-') {
                $cleaned[] = $trimmed;
            }
        }

        return !empty($cleaned) ? array_values(array_unique($cleaned)) : null;
    }

    /**
     * Parse field string opsional.
     */
    private function parseStringField(array $row, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (isset($row[$key])) {
                $val = trim((string) $row[$key]);
                if ($val !== '' && $val !== '-') {
                    return $val;
                }
            }
        }
        return null;
    }
}
