<?php
/**
 * includes/crypto.php
 * ─────────────────────────────────────────────────────────────
 * AES-256-CBC encryption / decryption helpers.
 *
 * Each password is encrypted with a fresh random IV so that
 * identical passwords produce different ciphertext.
 *
 * Storage format (both values are base64-encoded and saved
 * in separate DB columns):
 *   encrypted_password  – ciphertext
 *   iv                  – 16-byte IV
 * ─────────────────────────────────────────────────────────────
 */

const CIPHER = 'AES-256-CBC';

/**
 * Encrypt a plaintext string.
 *
 * @param  string $plaintext  The password to encrypt.
 * @return array{ciphertext: string, iv: string}
 *         Both values are base64-encoded.
 */
function encryptPassword(string $plaintext): array
{
    // openssl_random_pseudo_bytes returns cryptographically strong bytes
    $iv         = openssl_random_pseudo_bytes(openssl_cipher_iv_length(CIPHER));
    $ciphertext = openssl_encrypt($plaintext, CIPHER, AES_KEY, OPENSSL_RAW_DATA, $iv);

    if ($ciphertext === false) {
        throw new RuntimeException('Encryption failed.');
    }

    return [
        'ciphertext' => base64_encode($ciphertext),
        'iv'         => base64_encode($iv),
    ];
}

/**
 * Decrypt a ciphertext string.
 *
 * @param  string $ciphertext  Base64-encoded ciphertext.
 * @param  string $iv          Base64-encoded IV.
 * @return string              Decrypted plaintext.
 */
function decryptPassword(string $ciphertext, string $iv): string
{
    $plaintext = openssl_decrypt(
        base64_decode($ciphertext),
        CIPHER,
        AES_KEY,
        OPENSSL_RAW_DATA,
        base64_decode($iv)
    );

    if ($plaintext === false) {
        throw new RuntimeException('Decryption failed.');
    }

    return $plaintext;
}
