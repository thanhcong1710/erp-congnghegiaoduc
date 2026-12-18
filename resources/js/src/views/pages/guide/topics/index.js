// Danh sách chủ đề hướng dẫn sử dụng – thêm chủ đề mới: tạo component trong thư mục này rồi khai báo ở đây
export default [
  {
    slug: 'thanh-toan-qr',
    title: 'Thanh toán QR & đối soát tự động',
    icon: '💳',
    summary: 'Tạo mã QR chuyển khoản cho hợp đồng, gửi học viên qua Zalo, hệ thống tự ghi nhận và duyệt phiếu thu.',
    component: () => import('./PaymentQrGuide.vue')
  }
]
