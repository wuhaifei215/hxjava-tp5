<?php
// +----------------------------------------------------------------------
// | 支付类型配置
// +----------------------------------------------------------------------

return [
    // 菲律宾支付通道
    'PAYTYPES' => [
        ['id' => 1, 'name' => 'GCash直连', 'currency' => 'PHP'],
        ['id' => 2, 'name' => 'GCash扫码', 'currency' => 'PHP'],
        ['id' => 3, 'name' => 'Maya', 'currency' => 'PHP'],
        ['id' => 4, 'name' => 'VietQR', 'currency' => 'VND'],
        ['id' => 5, 'name' => 'Bank Transfer', 'currency' => 'PHP'],
        
        // 印度支付通道
        ['id' => 10, 'name' => 'UPI', 'currency' => 'INR'],
        ['id' => 11, 'name' => 'Bank', 'currency' => 'INR'],
        
        // 印尼支付通道
        ['id' => 20, 'name' => 'OVO', 'currency' => 'IDR'],
        ['id' => 21, 'name' => 'Dana', 'currency' => 'IDR'],
        
        // 巴西支付通道
        ['id' => 30, 'name' => 'PIX', 'currency' => 'BRL'],
        ['id' => 31, 'name' => 'Boleto', 'currency' => 'BRL'],
        
        // 巴基斯坦支付通道
        ['id' => 40, 'name' => 'JazzCash', 'currency' => 'PKR'],
        ['id' => 41, 'name' => 'EasyPaisa', 'currency' => 'PKR'],
    ],
];
