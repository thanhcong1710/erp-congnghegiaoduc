// Danh sách chủ đề hướng dẫn sử dụng.
// Thêm chủ đề mới: tạo component trong thư mục này (nhận prop `tab`) rồi khai báo ở đây.
// section.key dùng cho link ?tab=<key>; keywords phục vụ ô tìm kiếm.
// section.access: 'login' = chỉ hiện khi đã đăng nhập.
export default [
  {
    slug: 'thanh-toan-qr',
    title: 'Thanh toán QR & đối soát',
    icon: 'CreditCardIcon',
    summary: 'Gửi mã QR học phí cho học viên, hệ thống tự ghi nhận tiền và duyệt phiếu thu.',
    component: () => import('./PaymentQrGuide.vue'),
    sections: [
      { key: 'tong-quan', icon: 'CompassIcon', title: 'Tổng quan', desc: 'Quy trình từ lúc tạo hợp đồng đến khi nhận tiền.', keywords: 'quy trình đặt cọc đủ phí công nợ mã chuyển khoản' },
      { key: 'ec', icon: 'SendIcon', title: 'EC / Tư vấn', desc: 'Lấy mã QR và gửi cho học viên qua Zalo.', keywords: 'lấy mã qr copy link copy ảnh tin nhắn zalo tạo phiếu thu nhập học hợp đồng sale' },
      { key: 'hoc-vien', icon: 'SmartphoneIcon', title: 'Học viên / Phụ huynh', desc: 'Mở link, quét QR và chuyển khoản.', keywords: 'quét qr chuyển khoản nội dung ngân hàng số tiền học phí' },
      { key: 'ke-toan', icon: 'CheckSquareIcon', title: 'Kế toán', desc: 'Xử lý giao dịch cần đối soát, tránh thu trùng.', keywords: 'đối soát ngân hàng gán hợp đồng duyệt đóng phí thu trùng bỏ qua thêm giao dịch tay chuyển thừa phiếu thu' },
      { key: 'faq', icon: 'HelpCircleIcon', title: 'Câu hỏi thường gặp', desc: 'Hết hạn QR, quên nội dung, chuyển nhiều lần.', keywords: 'hết hạn quên nội dung chuyển 2 lần bao lâu in phiếu thu hỏi đáp' }
    ]
  },
  {
    slug: 'bai-tap-ve-nha',
    title: 'Bài tập về nhà',
    icon: 'BookOpenIcon',
    summary: 'Giao bài TOEIC Speaking & Writing qua link riêng, chấm trên điện thoại với AI gợi ý.',
    component: () => import('./HomeworkGuide.vue'),
    sections: [
      { key: 'overview', icon: 'CompassIcon', title: 'Tổng quan', desc: 'Quy trình một buổi bài tập.', keywords: 'quy trình speaking writing toeic' },
      { key: 'teacher', icon: 'UsersIcon', title: 'Giáo viên', desc: 'Gửi link cho lớp và theo dõi nộp bài.', keywords: 'gửi link zalo lớp nộp bài lịch bài tập hạn nộp' },
      { key: 'student', icon: 'SmartphoneIcon', title: 'Học viên', desc: 'Làm bài, nộp bài và xem nhận xét.', keywords: 'làm bài nộp video speaking writing xem điểm nhận xét' },
      { key: 'grading', icon: 'EditIcon', title: 'Chấm bài & AI', desc: 'Dùng gợi ý AI và chốt điểm.', keywords: 'chấm bài ai gợi ý nâng band điểm ets lỗi ngữ pháp' },
      { key: 'admin', icon: 'SettingsIcon', title: 'Quản lý', desc: 'Giáo trình, mô tả tranh, thống kê AI.', keywords: 'giáo trình mô tả tranh thống kê độ chính xác', access: 'login' },
      { key: 'pricing', icon: 'TagIcon', title: 'Bảng giá', desc: 'Các gói AI và mức dùng thực tế.', keywords: 'giá gói lưu trữ lượt text video' }
    ]
  }
]

// Lối vào nhanh theo vai trò ở trang chủ hướng dẫn
export const roles = [
  { name: 'EC / Tư vấn', links: [{ topic: 'thanh-toan-qr', tab: 'ec', text: 'Gửi mã QR học phí' }] },
  { name: 'Kế toán', links: [{ topic: 'thanh-toan-qr', tab: 'ke-toan', text: 'Đối soát ngân hàng' }] },
  { name: 'Giáo viên', links: [{ topic: 'bai-tap-ve-nha', tab: 'teacher', text: 'Giao bài cho lớp' }, { topic: 'bai-tap-ve-nha', tab: 'grading', text: 'Chấm bài với AI' }] },
  { name: 'Học viên / Phụ huynh', links: [{ topic: 'thanh-toan-qr', tab: 'hoc-vien', text: 'Đóng học phí bằng QR' }, { topic: 'bai-tap-ve-nha', tab: 'student', text: 'Làm bài tập về nhà' }] }
]
