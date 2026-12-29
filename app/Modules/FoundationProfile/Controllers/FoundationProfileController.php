<?php

namespace App\Modules\FoundationProfile\Controllers;

use App\Core\AuditLog;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Validator;

final class FoundationProfileController extends Controller
{
    public function edit(): void
    {
        $this->requirePermission('foundation_profile.view');

        $this->render('foundation-profile.edit', [
            'title' => '基金會基本資料',
            'section' => '系統設定',
            'active' => 'foundation-profile',
            'profile' => foundation_profile(),
            'printable' => false,
        ]);
    }

    public function update(): void
    {
        $this->requirePermission('foundation_profile.manage');

        if ($error = Validator::required($_POST, [
            'foundation_name' => '基金會名稱',
        ])) {
            $this->backWithInput('/foundation-profile', $_POST, $error);
        }

        $month = (int) ($_POST['fiscal_year_start_month'] ?? 1);
        if ($month < 1 || $month > 12) {
            $month = 1;
        }

        // 基本工資(月薪):供「領款收據」二代健保補充保費說明文字引用,每年可自行調整,不需改程式碼。
        $minimumWage = (int) ($_POST['minimum_wage'] ?? 0);
        if ($minimumWage <= 0) {
            $minimumWage = (int) (foundation_profile()['minimum_wage'] ?? 30900);
        }

        $currentLogo = trim((string) (foundation_profile()['logo_path'] ?? ''));
        $logoPath = $currentLogo !== '' ? $currentLogo : null;

        if (!empty($_POST['remove_logo'])) {
            $this->deleteUploadedImage($currentLogo);
            $logoPath = null;
        } elseif (isset($_FILES['logo']) && ($_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $stored = $this->storeUploadedImage($_FILES['logo'], 'logo');
            if ($stored === null) {
                $this->backWithInput('/foundation-profile', $_POST, 'LOGO 上傳失敗:請提供 5MB 以內的 PNG／JPG／GIF／WEBP 圖片。');
            }
            $this->deleteUploadedImage($currentLogo);
            $logoPath = $stored;
        }

        $currentSeal = trim((string) (foundation_profile()['seal_path'] ?? ''));
        $sealPath = $currentSeal !== '' ? $currentSeal : null;

        if (!empty($_POST['remove_seal'])) {
            $this->deleteUploadedImage($currentSeal);
            $sealPath = null;
        } elseif (isset($_FILES['seal']) && ($_FILES['seal']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $stored = $this->storeUploadedImage($_FILES['seal'], 'seal');
            if ($stored === null) {
                $this->backWithInput('/foundation-profile', $_POST, '官印上傳失敗:請提供 5MB 以內的 PNG／JPG／GIF／WEBP 圖片。');
            }
            $this->deleteUploadedImage($currentSeal);
            $sealPath = $stored;
        }

        Database::pdo()->prepare(
            'INSERT INTO foundation_profiles
             (id, foundation_name, english_name, tax_id, registration_no, competent_authority, approval_date, approval_doc_no, representative, executive_director, undertaker, phone, email, website, logo_path, seal_path, address, mailing_address, mission, service_area, fiscal_year_start_month, minimum_wage, updated_by, created_at, updated_at)
             VALUES
             (1, :foundation_name, :english_name, :tax_id, :registration_no, :competent_authority, :approval_date, :approval_doc_no, :representative, :executive_director, :undertaker, :phone, :email, :website, :logo_path, :seal_path, :address, :mailing_address, :mission, :service_area, :fiscal_year_start_month, :minimum_wage, :updated_by, :created_at, :updated_at)
             ON DUPLICATE KEY UPDATE
               foundation_name = VALUES(foundation_name),
               english_name = VALUES(english_name),
               tax_id = VALUES(tax_id),
               registration_no = VALUES(registration_no),
               competent_authority = VALUES(competent_authority),
               approval_date = VALUES(approval_date),
               approval_doc_no = VALUES(approval_doc_no),
               representative = VALUES(representative),
               executive_director = VALUES(executive_director),
               undertaker = VALUES(undertaker),
               phone = VALUES(phone),
               email = VALUES(email),
               website = VALUES(website),
               logo_path = VALUES(logo_path),
               seal_path = VALUES(seal_path),
               address = VALUES(address),
               mailing_address = VALUES(mailing_address),
               mission = VALUES(mission),
               service_area = VALUES(service_area),
               fiscal_year_start_month = VALUES(fiscal_year_start_month),
               minimum_wage = VALUES(minimum_wage),
               updated_by = VALUES(updated_by),
               updated_at = VALUES(updated_at)'
        )->execute([
            'foundation_name' => trim((string) $_POST['foundation_name']),
            'english_name' => trim((string) ($_POST['english_name'] ?? '')),
            'tax_id' => trim((string) ($_POST['tax_id'] ?? '')),
            'registration_no' => trim((string) ($_POST['registration_no'] ?? '')),
            'competent_authority' => trim((string) ($_POST['competent_authority'] ?? '')),
            'approval_date' => $this->dateOrNull('approval_date'),
            'approval_doc_no' => trim((string) ($_POST['approval_doc_no'] ?? '')),
            'representative' => trim((string) ($_POST['representative'] ?? '')),
            'executive_director' => trim((string) ($_POST['executive_director'] ?? '')),
            'undertaker' => trim((string) ($_POST['undertaker'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'website' => trim((string) ($_POST['website'] ?? '')),
            'logo_path' => $logoPath,
            'seal_path' => $sealPath,
            'address' => trim((string) ($_POST['address'] ?? '')),
            'mailing_address' => trim((string) ($_POST['mailing_address'] ?? '')),
            'mission' => trim((string) ($_POST['mission'] ?? '')),
            'service_area' => trim((string) ($_POST['service_area'] ?? '')),
            'fiscal_year_start_month' => $month,
            'minimum_wage' => $minimumWage,
            'updated_by' => auth()->user()['id'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditLog::write('update', 'foundation_profile', 'foundation_profiles', 1);
        flash('success', '基金會基本資料已更新。');
        redirect('/foundation-profile');
    }

    private function dateOrNull(string $key): ?string
    {
        $value = trim((string) ($_POST[$key] ?? ''));
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }

    /**
     * 驗證並儲存上傳的圖片(LOGO 或官印),回傳相對於 storage/ 的路徑;失敗回傳 null。
     *
     * @param array<string, mixed> $file
     */
    private function storeUploadedImage(array $file, string $prefix): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return null;
        }

        if ((int) ($file['size'] ?? 0) <= 0 || (int) $file['size'] > 5 * 1024 * 1024) {
            return null;
        }

        $extByType = [
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_GIF => 'gif',
            IMAGETYPE_WEBP => 'webp',
        ];
        $info = @getimagesize($tmp);
        if ($info === false || !isset($extByType[$info[2]])) {
            return null;
        }
        $extension = $extByType[$info[2]];

        $dir = storage_path('private_uploads/foundation');
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return null;
        }

        $name = $prefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $extension;
        $target = $dir . DIRECTORY_SEPARATOR . $name;
        if (!move_uploaded_file($tmp, $target)) {
            return null;
        }

        return 'private_uploads/foundation/' . $name;
    }

    private function deleteUploadedImage(string $relativePath): void
    {
        $relativePath = trim($relativePath);
        if ($relativePath === '' || !str_starts_with($relativePath, 'private_uploads/foundation/')) {
            return;
        }

        $full = storage_path($relativePath);
        if (is_file($full)) {
            @unlink($full);
        }
    }
}
