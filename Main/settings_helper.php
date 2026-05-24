<?php
/**
 * Helper: load business settings from system_setting table
 * Returns array with business identity + print header settings
 * Can be included from any page
 */
function getBusinessSettings() {
    static $cache = null;
    if ($cache !== null) return $cache;
    
    $defaults = [
        'business_name'  => 'PBK POS',
        'business_logo'  => 'Assets/logo.png',
        'print_shop_name'=> 'PBK DISTRIBUTERS',
        'print_subtitle' => 'Newspaper & Magazine Distribution',
        'print_address'  => 'Sri Lanka',
        'print_phone'    => '0XX-XXXXXXX',
        'print_footer'   => "Thank you for your business!\nGoods once sold cannot be returned\nwithout prior agreement.",
        'print_language' => 'sinhala'
    ];
    
    try {
        Database::setUpConnection();
        $rs = Database::search("SELECT setting_key, setting_value FROM system_setting");
        while ($row = $rs->fetch_assoc()) {
            if (array_key_exists($row['setting_key'], $defaults) && $row['setting_value'] !== null && $row['setting_value'] !== '') {
                $defaults[$row['setting_key']] = $row['setting_value'];
            }
        }
    } catch (Exception $e) {
        // Fall back to defaults
    }
    
    $cache = $defaults;
    return $cache;
}
