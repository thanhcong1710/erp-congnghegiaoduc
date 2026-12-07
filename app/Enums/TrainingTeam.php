<?php

namespace App\Enums;

/**
 * Team Đào tạo gắn với nhập học (agreements.training_team_id).
 * Hợp đồng có Team ĐT: hoa hồng sale chia 50% cho sale, 50% cho Team ĐT.
 */
class TrainingTeam
{
    // Tỷ lệ hoa hồng Team ĐT được hưởng (phần còn lại cho cá nhân sale)
    const COMMISSION_SHARE = 0.5;

    // id => [tên team, user_id trưởng nhóm giáo viên]
    const TEAMS = [
        1 => ['name' => 'ĐT - Team Hạ', 'leader_id' => 85],
        2 => ['name' => 'ĐT - Team Hương Giang', 'leader_id' => 88],
        3 => ['name' => 'ĐT - Team Hoàn', 'leader_id' => 438],
    ];

    public static function isValid($teamId)
    {
        return isset(self::TEAMS[(int) $teamId]);
    }

    public static function name($teamId)
    {
        return self::TEAMS[(int) $teamId]['name'] ?? '';
    }

    // Chuẩn hoá input: id hợp lệ hoặc null (bỏ trống)
    public static function normalize($teamId)
    {
        return self::isValid($teamId) ? (int) $teamId : null;
    }

    /**
     * Chia hoa hồng sale: có Team ĐT → sale 50%, Team ĐT 50%; không có → sale 100%.
     * @return array [phần của sale, phần của Team ĐT]
     */
    public static function splitCommission($commission, $teamId)
    {
        if (!self::isValid($teamId)) {
            return [$commission, 0];
        }
        $teamShare = $commission * self::COMMISSION_SHARE;
        return [$commission - $teamShare, $teamShare];
    }
}
