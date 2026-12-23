<?php
require_once __DIR__ . '/api-common.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function account_addresses(mysqli $connection, int $userId): array
{
    $statement = $connection->prepare(
        'SELECT id, label, recipient_name, phone, address_line, city, province, postal_code, is_default
         FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC'
    );
    $statement->bind_param('i', $userId);
    $statement->execute();
    $result = $statement->get_result();
    $addresses = [];
    while ($row = $result->fetch_assoc()) {
        $addresses[] = [
            'id' => (int) $row['id'],
            'label' => $row['label'],
            'recipientName' => $row['recipient_name'],
            'phone' => $row['phone'],
            'addressLine' => $row['address_line'],
            'city' => $row['city'],
            'province' => $row['province'],
            'postalCode' => $row['postal_code'],
            'isDefault' => (bool) $row['is_default'],
        ];
    }
    $statement->close();
    return $addresses;
}

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
        api_require_method('GET');
        $user = api_require_user();
        $userId = (int) $user['id'];
        $statement = $koneksi->prepare(
            'SELECT name, email, phone FROM users WHERE id = ? LIMIT 1'
        );
        $statement->bind_param('i', $userId);
        $statement->execute();
        $profile = $statement->get_result()->fetch_assoc();
        $statement->close();
        if (!$profile) {
            api_reply(['error' => 'Akun tidak ditemukan.'], 404);
        }
        api_reply([
            'profile' => $profile,
            'addresses' => $user['role'] === 'customer'
                ? account_addresses($koneksi, $userId)
                : [],
        ]);
    }

    api_require_method('POST');
    $user = api_require_user();
    $body = api_body();
    $userId = (int) $user['id'];
    $action = (string) ($body['action'] ?? '');

    if ($action === 'profile') {
        $name = trim((string) ($body['name'] ?? ''));
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $phone = trim((string) ($body['phone'] ?? ''));
        if ($name === '' || mb_strlen($name) > 100 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120 ||
            mb_strlen($phone) > 25) {
            api_reply(['error' => 'Nama, email, atau nomor telepon tidak valid.'], 422);
        }
        $statement = $koneksi->prepare(
            'UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?'
        );
        $statement->bind_param('sssi', $name, $email, $phone, $userId);
        try {
            $statement->execute();
        } catch (mysqli_sql_exception $error) {
            if ((int) $error->getCode() === 1062) {
                api_reply(['error' => 'Email tersebut sudah digunakan akun lain.'], 409);
            }
            throw $error;
        }
        $statement->close();
        $_SESSION['knightshop_user']['name'] = $name;
        $_SESSION['knightshop_user']['email'] = $email;
        api_reply(['profile' => ['name' => $name, 'email' => $email, 'phone' => $phone]]);
    }

    if ($action === 'password') {
        $currentPassword = (string) ($body['currentPassword'] ?? '');
        $newPassword = (string) ($body['newPassword'] ?? '');
        if (strlen($newPassword) < 8 || strlen($newPassword) > 4096) {
            api_reply(['error' => 'Kata sandi baru harus terdiri dari minimal 8 karakter.'], 422);
        }
        $statement = $koneksi->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
        $statement->bind_param('i', $userId);
        $statement->execute();
        $account = $statement->get_result()->fetch_assoc();
        $statement->close();
        if (!$account || !password_verify($currentPassword, $account['password'])) {
            api_reply(['error' => 'Kata sandi saat ini tidak sesuai.'], 422);
        }
        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $statement = $koneksi->prepare('UPDATE users SET password = ? WHERE id = ?');
        $statement->bind_param('si', $passwordHash, $userId);
        $statement->execute();
        $statement->close();
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        api_reply(['ok' => true, 'csrfToken' => api_csrf_token()]);
    }

    if ($user['role'] !== 'customer') {
        api_reply(['error' => 'Fitur alamat hanya tersedia untuk pelanggan.'], 403);
    }

    if ($action === 'address-save') {
        $addressId = filter_var($body['id'] ?? null, FILTER_VALIDATE_INT);
        $label = trim((string) ($body['label'] ?? 'Rumah'));
        $recipient = trim((string) ($body['recipientName'] ?? ''));
        $phone = preg_replace('/[\s()-]/', '', (string) ($body['phone'] ?? ''));
        $line = trim((string) ($body['addressLine'] ?? ''));
        $city = trim((string) ($body['city'] ?? ''));
        $province = trim((string) ($body['province'] ?? ''));
        $postalCode = trim((string) ($body['postalCode'] ?? ''));
        $isDefault = !empty($body['isDefault']);
        if (($addressId !== false && $addressId !== null && $addressId < 1) ||
            $label === '' || mb_strlen($label) > 50 ||
            $recipient === '' || mb_strlen($recipient) > 100 ||
            !preg_match('/^(?:\+62|62|0)8[1-9][0-9]{7,11}$/', $phone) ||
            mb_strlen($phone) > 25 ||
            $line === '' || mb_strlen($line) > 2000 ||
            $city === '' || mb_strlen($city) > 100 ||
            $province === '' || mb_strlen($province) > 100 ||
            $postalCode === '' || mb_strlen($postalCode) > 15) {
            api_reply(['error' => 'Lengkapi label, penerima, nomor HP, alamat, kota, provinsi, dan kode pos dengan benar.'], 422);
        }

        $koneksi->begin_transaction();
        try {
            $lockUser = $koneksi->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
            $lockUser->bind_param('i', $userId);
            $lockUser->execute();
            $lockUser->close();

            if ($addressId !== false && $addressId !== null) {
                $ownerCheck = $koneksi->prepare(
                    'SELECT id FROM addresses WHERE id = ? AND user_id = ? FOR UPDATE'
                );
                $ownerCheck->bind_param('ii', $addressId, $userId);
                $ownerCheck->execute();
                $owned = $ownerCheck->get_result()->fetch_assoc();
                $ownerCheck->close();
                if (!$owned) {
                    throw new DomainException('Alamat tidak ditemukan.', 404);
                }
            } else {
                $addressId = null;
            }

            $countStatement = $koneksi->prepare('SELECT COUNT(*) AS total FROM addresses WHERE user_id = ?');
            $countStatement->bind_param('i', $userId);
            $countStatement->execute();
            $addressCount = (int) $countStatement->get_result()->fetch_assoc()['total'];
            $countStatement->close();
            $isDefault = $isDefault || $addressCount === 0;
            if ($isDefault) {
                $clearDefault = $koneksi->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = ?');
                $clearDefault->bind_param('i', $userId);
                $clearDefault->execute();
                $clearDefault->close();
            }

            if ($addressId !== null) {
                $statement = $koneksi->prepare(
                    'UPDATE addresses SET label = ?, recipient_name = ?, phone = ?, address_line = ?,
                     city = ?, province = ?, postal_code = ?, is_default = ?
                     WHERE id = ? AND user_id = ?'
                );
                $statement->bind_param(
                    'sssssssiii',
                    $label,
                    $recipient,
                    $phone,
                    $line,
                    $city,
                    $province,
                    $postalCode,
                    $isDefault,
                    $addressId,
                    $userId
                );
            } else {
                $statement = $koneksi->prepare(
                    'INSERT INTO addresses
                     (user_id, label, recipient_name, phone, address_line, city, province, postal_code, is_default)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $statement->bind_param(
                    'isssssssi',
                    $userId,
                    $label,
                    $recipient,
                    $phone,
                    $line,
                    $city,
                    $province,
                    $postalCode,
                    $isDefault
                );
            }
            $statement->execute();
            $statement->close();
            $koneksi->commit();
        } catch (Throwable $error) {
            $koneksi->rollback();
            throw $error;
        }
        api_reply(['addresses' => account_addresses($koneksi, $userId)]);
    }

    if ($action === 'address-delete') {
        $addressId = filter_var($body['id'] ?? null, FILTER_VALIDATE_INT);
        if ($addressId === false || $addressId < 1) {
            api_reply(['error' => 'Alamat yang dipilih tidak valid.'], 422);
        }
        $koneksi->begin_transaction();
        try {
            $lockUser = $koneksi->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
            $lockUser->bind_param('i', $userId);
            $lockUser->execute();
            $lockUser->close();
            $findAddress = $koneksi->prepare(
                'SELECT is_default FROM addresses WHERE id = ? AND user_id = ? FOR UPDATE'
            );
            $findAddress->bind_param('ii', $addressId, $userId);
            $findAddress->execute();
            $address = $findAddress->get_result()->fetch_assoc();
            $findAddress->close();
            if (!$address) {
                throw new DomainException('Alamat tidak ditemukan.', 404);
            }
            $deleteAddress = $koneksi->prepare('DELETE FROM addresses WHERE id = ? AND user_id = ?');
            $deleteAddress->bind_param('ii', $addressId, $userId);
            $deleteAddress->execute();
            $deleteAddress->close();
            if ((int) $address['is_default'] === 1) {
                $setNextDefault = $koneksi->prepare(
                    'UPDATE addresses SET is_default = 1 WHERE user_id = ? ORDER BY id DESC LIMIT 1'
                );
                $setNextDefault->bind_param('i', $userId);
                $setNextDefault->execute();
                $setNextDefault->close();
            }
            $koneksi->commit();
        } catch (Throwable $error) {
            $koneksi->rollback();
            throw $error;
        }
        api_reply(['addresses' => account_addresses($koneksi, $userId)]);
    }

    api_reply(['error' => 'Aksi akun tidak dikenal.'], 404);
} catch (DomainException $error) {
    api_reply(['error' => $error->getMessage()], $error->getCode() ?: 400);
} catch (mysqli_sql_exception $error) {
    error_log('KnightShop account API: ' . $error->getMessage());
    api_reply(['error' => 'Perubahan akun gagal karena database bermasalah.'], 500);
} catch (Throwable $error) {
    error_log('KnightShop account API: ' . $error->getMessage());
    api_reply(['error' => 'Perubahan akun tidak dapat diproses.'], 500);
}
