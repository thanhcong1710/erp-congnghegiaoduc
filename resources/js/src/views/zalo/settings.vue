<template>
  <div id="zalo-settings" class="ev-page">
    <!-- Chưa cấu hình .env -->
    <div v-if="loaded && !status.configured" class="ev-card zs-empty">
      <i class="feather icon-message-circle"></i>
      <h3>Chưa cấu hình Zalo OA</h3>
      <p>Khai báo các khoá sau trong file <code>.env</code> của máy chủ rồi tải lại trang. Khi chưa khai báo, hệ thống giữ nguyên luồng gửi link thủ công.</p>
      <pre>ZALO_APP_ID=...
ZALO_APP_SECRET=...
ZALO_OA_SECRET_KEY=...        # khoá xác thực webhook
ZALO_SITE_VERIFICATION=...    # (tuỳ chọn) mã xác thực tên miền</pre>
    </div>
    <div v-else-if="loaded && !status.enabled" class="ev-card zs-empty">
      <i class="feather icon-database"></i>
      <h3>Chưa khởi tạo bảng dữ liệu Zalo</h3>
      <p>Cần chạy migration <code>2026_12_02_000001_create_zalo_oa_tables</code>.</p>
    </div>
    <div v-else-if="loaded && !data" class="ev-card zs-empty">
      <i class="feather icon-lock"></i>
      <h3>Bạn không có quyền quản trị Zalo OA</h3>
    </div>

    <template v-else-if="data">
      <!-- ============ BANNER OA ============ -->
      <div class="ev-card zs-banner">
        <div class="zs-banner__oa">
          <img v-if="data.oa.avatar" :src="data.oa.avatar" class="zs-avatar" alt="" />
          <span v-else class="zs-avatar zs-avatar--ph"><i class="feather icon-message-circle"></i></span>
          <div>
            <div class="zs-banner__name">
              {{ data.oa.name || 'Zalo Official Account' }}
              <span class="ev-badge no-dot" :class="data.connected ? 'ev-badge--success' : 'ev-badge--warning'">{{ data.connected ? 'Đã liên kết' : 'Chưa liên kết' }}</span>
            </div>
            <div class="zs-banner__meta">
              <span v-if="data.oa.oa_id"><i class="feather icon-hash"></i>OA ID: {{ data.oa.oa_id }}</span>
              <span><i class="feather icon-key"></i>App ID: {{ data.env.app_id }}</span>
              <span v-if="data.connected_at"><i class="feather icon-clock"></i>Liên kết {{ fmt(data.connected_at) }}<template v-if="data.connected_by"> · {{ data.connected_by }}</template></span>
            </div>
          </div>
        </div>
        <div class="zs-kpis">
          <div class="zs-kpi"><b>{{ num(data.stats.following) }}</b><span>Đang quan tâm</span></div>
          <div class="zs-kpi"><b>{{ num(data.stats.linked) }}</b><span>Đã liên kết PH</span></div>
          <div class="zs-kpi"><b>{{ num(data.stats.unassigned) }}</b><span>Chưa phân công</span></div>
        </div>
        <div class="zs-banner__acts">
          <button class="ev-btn ev-btn--primary" @click="connect"><i class="feather icon-link"></i>{{ data.connected ? 'Liên kết lại OA' : 'Liên kết OA' }}</button>
          <button v-if="data.connected" class="ev-btn ev-btn--ghost" @click="sync" :disabled="busy"><i class="feather icon-refresh-cw"></i>Đồng bộ người quan tâm</button>
        </div>
      </div>

      <div class="ev-tabs zs-tabs">
        <button v-for="t in tabs" :key="t.key" class="ev-tab" :class="{ 'is-active': tab === t.key }" @click="tab = t.key">
          <i :class="'feather ' + t.icon"></i> {{ t.label }}
        </button>
      </div>

      <!-- ============ TAB 1: KẾT NỐI ============ -->
      <div v-show="tab === 'connect'" class="zs-grid">
        <div class="ev-card zs-card">
          <h4 class="zs-card__title"><i class="feather icon-check-square"></i>Kiểm tra cấu hình</h4>
          <ul class="zs-checks">
            <li :class="ok(true)"><i class="feather icon-check-circle"></i>ZALO_APP_ID / ZALO_APP_SECRET đã khai báo</li>
            <li :class="ok(data.env.oa_secret_key)"><i :class="'feather ' + (data.env.oa_secret_key ? 'icon-check-circle' : 'icon-alert-triangle')"></i>ZALO_OA_SECRET_KEY (webhook) {{ data.env.oa_secret_key ? 'đã khai báo' : 'chưa khai báo – không nhận được tin nhắn / tự liên kết' }}</li>
            <li :class="ok(data.connected)"><i :class="'feather ' + (data.connected ? 'icon-check-circle' : 'icon-alert-triangle')"></i>OA {{ data.connected ? 'đã cấp quyền cho ứng dụng' : 'chưa liên kết – bấm “Liên kết OA”' }}</li>
            <li :class="ok(!data.last_token_error)"><i :class="'feather ' + (!data.last_token_error ? 'icon-check-circle' : 'icon-alert-triangle')"></i>{{ data.last_token_error ? 'Lỗi làm mới token: ' + data.last_token_error : 'Token tự làm mới mỗi giờ (cron zalo:refreshToken)' }}</li>
          </ul>
          <div v-if="data.connected" class="ev-info-grid zs-token">
            <div class="ev-info-cell"><div class="ev-info-cell__label">Access token hết hạn</div><div class="ev-info-cell__val">{{ fmt(data.access_expires_at) }}</div></div>
            <div class="ev-info-cell"><div class="ev-info-cell__label">Refresh token hết hạn</div><div class="ev-info-cell__val">{{ fmt(data.refresh_expires_at) }}</div></div>
            <div class="ev-info-cell"><div class="ev-info-cell__label">Làm mới gần nhất</div><div class="ev-info-cell__val">{{ fmt(data.token_refreshed_at) }}</div></div>
          </div>
          <div class="zs-row-btns">
            <button v-if="data.connected" class="ev-btn ev-btn--ghost ev-btn--sm" @click="refreshToken"><i class="feather icon-rotate-cw"></i>Làm mới token</button>
            <button class="ev-btn ev-btn--ghost ev-btn--sm" @click="manual.open = true"><i class="feather icon-edit-3"></i>Nhập refresh token thủ công</button>
            <button v-if="data.connected" class="ev-btn ev-btn--ghost ev-btn--sm zs-danger" @click="disconnect"><i class="feather icon-slash"></i>Ngắt liên kết</button>
          </div>
        </div>

        <div class="ev-card zs-card">
          <h4 class="zs-card__title"><i class="feather icon-globe"></i>Địa chỉ khai báo trên developers.zalo.me</h4>
          <label class="ev-field__label">Official Account Callback URL (mục Official Account → Thiết lập chung)</label>
          <div class="zs-copy"><input class="ev-input" :value="data.callback_url" readonly /><button class="ev-btn ev-btn--ghost" @click="copy(data.callback_url)"><i class="feather icon-copy"></i></button></div>
          <label class="ev-field__label">Webhook URL (mục Webhook)</label>
          <div class="zs-copy"><input class="ev-input" :value="data.webhook_url" readonly /><button class="ev-btn ev-btn--ghost" @click="copy(data.webhook_url)"><i class="feather icon-copy"></i></button></div>
          <div class="zs-hint">
            Bật các sự kiện webhook: <b>follow</b>, <b>unfollow</b>, <b>user_send_text</b>, <b>user_send_image</b>, <b>user_submit_info</b>, <b>oa_send_text</b>.
            Quyền ứng dụng cần cấp: gửi tin & quản lý người quan tâm, lấy thông tin người dùng, ZNS (nếu dùng).
          </div>
        </div>
      </div>

      <!-- ============ TAB 2: MẪU TIN & ZNS ============ -->
      <div v-show="tab === 'template'" class="zs-grid">
        <div class="ev-card zs-card">
          <h4 class="zs-card__title"><i class="feather icon-link-2"></i>Liên kết phụ huynh</h4>
          <label class="zs-check"><input v-model="opt.auto_link_shared_phone" type="checkbox" />Tự liên kết khi SĐT phụ huynh chia sẻ cho OA trùng khớp đúng 1 khách hàng trên CRM</label>
          <label class="ev-field__label">Tin chào khi phụ huynh quan tâm OA <span class="zs-vars">{oa_name}</span></label>
          <textarea v-model="opt.welcome_message" class="ev-input zs-textarea" rows="3"></textarea>
          <label class="ev-field__label">Tin báo liên kết thành công <span class="zs-vars">{parent_name} {students} {oa_name}</span></label>
          <textarea v-model="opt.link_success_message" class="ev-input zs-textarea" rows="3"></textarea>
        </div>
        <div class="ev-card zs-card">
          <h4 class="zs-card__title"><i class="feather icon-file-text"></i>Tin gửi nhận xét tuần</h4>
          <label class="ev-field__label">Nội dung tin tư vấn OA <span class="zs-vars">{student_name} {parent_name} {class_name} {week_no} {date_range} {lesson_title} {report_url} {branch_name}</span></label>
          <textarea v-model="opt.lesson_report_message" class="ev-input zs-textarea" rows="7"></textarea>
          <div class="zs-sep">ZNS dự phòng (khi phụ huynh chưa liên kết OA / ngoài khung 7 ngày tương tác)</div>
          <div class="ev-form-grid">
            <div>
              <label class="ev-field__label">Template ID ZNS (đã được Zalo duyệt)</label>
              <input v-model.trim="opt.zns_lesson_report_template_id" class="ev-input" placeholder="VD: 312345" />
            </div>
            <div>
              <label class="ev-field__label">Gửi thử tới SĐT</label>
              <div class="zs-copy"><input v-model.trim="testPhone" class="ev-input" placeholder="09xxxxxxxx" /><button class="ev-btn ev-btn--ghost" :disabled="!opt.zns_lesson_report_template_id" @click="testZns"><i class="feather icon-send"></i></button></div>
            </div>
            <div class="is-full">
              <label class="ev-field__label">Tham số template (JSON: tên tham số ZNS → biến)</label>
              <textarea v-model="opt.zns_lesson_report_params" class="ev-input zs-textarea zs-mono" rows="4" :placeholder="znsSample"></textarea>
            </div>
          </div>
        </div>
        <div class="zs-save">
          <button class="ev-btn ev-btn--primary" :disabled="busy" @click="saveOptions"><i class="feather icon-save"></i>Lưu cấu hình</button>
        </div>
      </div>

      <!-- ============ TAB 3: PHÂN QUYỀN & BÀN GIAO ============ -->
      <div v-show="tab === 'members'">
        <div v-if="orphans.length" class="zs-alert">
          <i class="feather icon-alert-triangle"></i>
          <div>
            <b>Có hội thoại chưa được bàn giao:</b>
            <span v-for="o in orphans" :key="o.user_id" class="zs-orphan">
              {{ o.name || ('#' + o.user_id) }} ({{ o.followers }} hội thoại{{ o.user_status != 1 ? ', tài khoản đã khoá' : '' }})
              <button class="ev-act-text ev-act-text--primary" @click="openHandover(o.user_id)">Bàn giao</button>
            </span>
          </div>
        </div>
        <div class="ev-card">
          <div class="ev-hero">
            <div class="ev-hero__main">
              <span class="ev-hero__icon"><i class="feather icon-users"></i></span>
              <div>
                <h4 class="ev-hero__title">Người dùng được phân quyền Zalo OA</h4>
                <p class="ev-hero__sub">Nhân viên OA (VD giáo viên, CSKH) chat với phụ huynh qua OA của trung tâm thay vì Zalo cá nhân → nghỉ việc chỉ cần bàn giao, lịch sử vẫn thuộc trung tâm</p>
              </div>
            </div>
            <div class="ev-hero__actions">
              <button class="ev-btn ev-btn--ghost" @click="openHandover()"><i class="feather icon-repeat"></i>Bàn giao</button>
              <button class="ev-btn ev-btn--primary" @click="openMember()"><i class="feather icon-user-plus"></i>Thêm người dùng</button>
            </div>
          </div>
          <div class="ev-table-wrap">
            <table class="ev-table">
              <thead>
                <tr>
                  <th>Người dùng</th>
                  <th>Chức vụ ERP</th>
                  <th class="is-center">Quyền OA</th>
                  <th class="is-center">Hội thoại phụ trách</th>
                  <th class="is-center">Trạng thái</th>
                  <th>Cấp bởi</th>
                  <th class="is-center">Thao tác</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!members.length"><td colspan="7" class="ev-state"><i class="feather icon-inbox"></i><div class="ev-state__title">Chưa phân quyền cho ai</div><div class="ev-state__sub">Admin hệ thống luôn có quyền quản trị OA.</div></td></tr>
                <tr v-for="m in members" :key="m.user_id" :class="{ 'zs-off': m.status != 1 }">
                  <td><div class="ev-strong">{{ m.name }}</div><div class="ev-person__meta">{{ m.hrm_id || m.email }}</div></td>
                  <td class="zs-roles">{{ m.roles || '—' }}</td>
                  <td class="is-center"><span class="ev-badge no-dot" :class="m.oa_role == 2 ? 'ev-badge--primary' : 'ev-badge--info'">{{ m.oa_role == 2 ? 'Quản trị OA' : 'Nhân viên OA' }}</span></td>
                  <td class="is-center"><span class="ev-score">{{ m.followers }}</span><span v-if="m.unread > 0" class="zs-unread">{{ m.unread }} chưa đọc</span></td>
                  <td class="is-center"><span class="ev-badge no-dot" :class="m.status == 1 ? 'ev-badge--success' : 'ev-badge--gray'">{{ m.status == 1 ? 'Đang hoạt động' : 'Đã thu hồi' }}</span></td>
                  <td><div>{{ m.granted_by_name || '—' }}</div><div class="ev-person__meta">{{ fmt(m.updated_at) }}</div></td>
                  <td class="is-center zs-acts">
                    <button class="ev-act ev-act--primary" title="Đổi quyền" @click="openMember(m)"><i class="feather icon-edit-2"></i></button>
                    <button class="ev-act ev-act--info" title="Bàn giao hội thoại" @click="openHandover(m.user_id)"><i class="feather icon-repeat"></i></button>
                    <button v-if="m.status == 1" class="ev-act ev-act--danger" title="Thu hồi quyền" @click="revoke(m)"><i class="feather icon-user-x"></i></button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="ev-card mt-4">
          <div class="ev-hero"><div class="ev-hero__main"><span class="ev-hero__icon"><i class="feather icon-clock"></i></span><div><h4 class="ev-hero__title">Lịch sử bàn giao</h4></div></div></div>
          <div class="ev-table-wrap">
            <table class="ev-table">
              <thead><tr><th>Thời gian</th><th>Người bàn giao</th><th>Người nhận</th><th class="is-center">Số hội thoại</th><th>Ghi chú</th><th>Thực hiện</th></tr></thead>
              <tbody>
                <tr v-if="!handovers.length"><td colspan="6" class="ev-state">Chưa có lượt bàn giao</td></tr>
                <tr v-for="h in handovers" :key="h.id">
                  <td class="nowrap">{{ fmt(h.created_at) }}</td>
                  <td><span class="ev-strong">{{ h.from_name }}</span><span v-if="h.revoked_from == 1" class="ev-badge ev-badge--gray no-dot zs-mini">Đã thu hồi quyền</span></td>
                  <td class="ev-strong">{{ h.to_name }}</td>
                  <td class="is-center"><span class="ev-score">{{ h.follower_count }}</span></td>
                  <td>{{ h.note || '—' }}</td>
                  <td>{{ h.creator_name }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </template>

    <!-- Popup: thêm / sửa quyền -->
    <vs-popup class="ev-modal ev-page" :title="memberForm.edit ? 'Đổi quyền Zalo OA' : 'Phân quyền Zalo OA cho người dùng'" :active.sync="memberForm.open">
      <div class="ev-form-grid">
        <div class="is-full">
          <label class="ev-field__label">Người dùng <span class="ev-req">*</span></label>
          <multiselect v-model="memberForm.user" :options="userOptions" label="label" track-by="id" placeholder="Gõ tên, email hoặc mã nhân viên..."
            :internal-search="false" :loading="userLoading" :disabled="memberForm.edit" selectLabel="" deselectLabel="" @search-change="searchUsers" />
        </div>
        <div class="is-full">
          <label class="ev-field__label">Quyền</label>
          <div class="zs-roles-pick">
            <label class="zs-radio" :class="{ 'is-on': memberForm.oa_role == 1 }"><input v-model="memberForm.oa_role" type="radio" :value="1" /><b>Nhân viên OA</b><span>Chat & gửi nhận xét cho phụ huynh mình phụ trách, tạo mã liên kết</span></label>
            <label class="zs-radio" :class="{ 'is-on': memberForm.oa_role == 2 }"><input v-model="memberForm.oa_role" type="radio" :value="2" /><b>Quản trị OA</b><span>Toàn quyền: cấu hình, xem mọi hội thoại, phân công, phân quyền, bàn giao</span></label>
          </div>
        </div>
      </div>
      <div class="ev-modal__foot">
        <button class="ev-btn ev-btn--ghost" @click="memberForm.open = false">Hủy</button>
        <button class="ev-btn ev-btn--primary" :disabled="!memberForm.user || busy" @click="saveMember"><i class="feather icon-check"></i>Lưu</button>
      </div>
    </vs-popup>

    <!-- Popup: bàn giao -->
    <vs-popup class="ev-modal ev-page" title="Bàn giao hội thoại Zalo OA" :active.sync="hand.open">
      <div class="zs-hint mb-3">Toàn bộ phụ huynh/hội thoại do người bàn giao phụ trách sẽ chuyển sang người nhận (kể cả mã liên kết họ đã tạo). Lịch sử tin nhắn giữ nguyên. Người nhận chưa có quyền sẽ được cấp quyền Nhân viên OA.</div>
      <div class="ev-form-grid">
        <div>
          <label class="ev-field__label">Người bàn giao (nghỉ việc / chuyển công tác) <span class="ev-req">*</span></label>
          <multiselect v-model="hand.from" :options="fromOptions" label="label" track-by="id" placeholder="Chọn người" selectLabel="" deselectLabel="" />
        </div>
        <div>
          <label class="ev-field__label">Người nhận <span class="ev-req">*</span></label>
          <multiselect v-model="hand.to" :options="userOptions" label="label" track-by="id" placeholder="Gõ tên người nhận..." :internal-search="false"
            :loading="userLoading" selectLabel="" deselectLabel="" @search-change="searchUsers" />
        </div>
        <div class="is-full">
          <label class="ev-field__label">Ghi chú</label>
          <input v-model.trim="hand.note" class="ev-input" placeholder="VD: GV nghỉ việc từ 01/12" />
        </div>
        <div class="is-full">
          <label class="zs-check"><input v-model="hand.revoke" type="checkbox" />Thu hồi quyền Zalo OA của người bàn giao</label>
        </div>
      </div>
      <div class="ev-modal__foot">
        <button class="ev-btn ev-btn--ghost" @click="hand.open = false">Hủy</button>
        <button class="ev-btn ev-btn--primary" :disabled="!hand.from || !hand.to || busy" @click="doHandover"><i class="feather icon-repeat"></i>Bàn giao</button>
      </div>
    </vs-popup>

    <!-- Popup: refresh token thủ công -->
    <vs-popup class="ev-modal ev-page" title="Liên kết OA bằng refresh token" :active.sync="manual.open">
      <div class="zs-hint mb-3">Dùng khi không thể liên kết qua nút “Liên kết OA”: vào <b>developers.zalo.me → Công cụ → API Explorer</b>, chọn loại “OA Access Token”, chọn OA, bấm “Lấy Access Token” rồi sao chép <b>Refresh token</b> dán vào đây.</div>
      <textarea v-model.trim="manual.token" class="ev-input zs-textarea zs-mono" rows="3" placeholder="Refresh token..."></textarea>
      <div class="ev-modal__foot">
        <button class="ev-btn ev-btn--ghost" @click="manual.open = false">Hủy</button>
        <button class="ev-btn ev-btn--primary" :disabled="!manual.token || busy" @click="saveManual"><i class="feather icon-check"></i>Liên kết</button>
      </div>
    </vs-popup>
  </div>
</template>

<script>
import axios from '@/http/axios.js'
import multiselect from 'vue-multiselect'
import moment from 'moment'
import '@/views/lms/evaluations/_shared/eval-ui.css'

export default {
  name: 'ZaloSettings',
  components: { multiselect },
  data() {
    return {
      loaded: false,
      busy: false,
      status: {},
      data: null,
      tab: 'connect',
      tabs: [
        { key: 'connect', label: 'Kết nối OA', icon: 'icon-link' },
        { key: 'template', label: 'Mẫu tin & ZNS', icon: 'icon-file-text' },
        { key: 'members', label: 'Phân quyền & bàn giao', icon: 'icon-users' }
      ],
      opt: {},
      testPhone: '',
      members: [],
      orphans: [],
      handovers: [],
      userOptions: [],
      userLoading: false,
      memberForm: { open: false, edit: false, user: null, oa_role: 1 },
      hand: { open: false, from: null, to: null, note: '', revoke: true },
      manual: { open: false, token: '' },
      znsSample: '{\n  "student_name": "{student_name}",\n  "class_name": "{class_name}",\n  "week": "{week_no}",\n  "report_token": "{report_token}"\n}'
    }
  },
  computed: {
    fromOptions() {
      const list = this.members.map(m => ({ id: m.user_id, label: `${m.name} (${m.followers} hội thoại)` }))
      this.orphans.forEach(o => { if (!list.find(x => x.id == o.user_id)) list.push({ id: o.user_id, label: `${o.name || '#' + o.user_id} (${o.followers} hội thoại)` }) })
      return list
    }
  },
  created() {
    if (this.$route.query.tab) this.tab = this.$route.query.tab
    this.load()
    window.addEventListener('message', this.onOauthMessage)
  },
  beforeDestroy() {
    window.removeEventListener('message', this.onOauthMessage)
  },
  methods: {
    fmt(d) { return d ? moment(d).format('DD/MM/YYYY HH:mm') : '—' },
    num(v) { return Number(v || 0).toLocaleString('vi-VN') },
    ok(v) { return v ? 'is-ok' : 'is-warn' },
    notify(res, silentOk) {
      const d = (res && res.data) || {}
      if (d.status == 1) { if (!silentOk && d.message) this.$vs.notify({ title: 'Thành công', text: d.message, color: 'success' }) } else this.$vs.notify({ title: 'Lỗi', text: d.message || 'Có lỗi xảy ra', color: 'danger', time: 6000 })
      return d.status == 1
    },
    load() {
      axios.g('/api/zalo/status').then(res => {
        this.status = (res.data && res.data.data) || {}
        if (!this.status.enabled) { this.loaded = true; return }
        return axios.g('/api/zalo/settings').then(r => {
          this.loaded = true
          if (r.data.status != 1) { this.data = null; return }
          this.data = r.data.data
          this.opt = Object.assign({}, this.data.options)
          this.loadMembers()
        })
      })
    },
    loadMembers() {
      axios.g('/api/zalo/members').then(res => {
        if (res.data.status != 1) return
        this.members = res.data.data.rows
        this.orphans = res.data.data.orphans
      })
      axios.g('/api/zalo/handovers').then(res => { if (res.data.status == 1) this.handovers = res.data.data })
    },
    copy(text) {
      const done = () => this.$vs.notify({ text: 'Đã sao chép', color: 'success' })
      if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(text).then(done)
      else {
        const ta = document.createElement('textarea'); ta.value = text; document.body.appendChild(ta); ta.select()
        try { document.execCommand('copy'); done() } catch (e) {}
        document.body.removeChild(ta)
      }
    },
    connect() {
      axios.g('/api/zalo/oauth/url').then(res => {
        if (!this.notify(res, true)) return
        const w = window.open(res.data.data.url, 'zalo-oauth', 'width=720,height=760')
        if (!w) window.location.href = res.data.data.url
      })
    },
    onOauthMessage(e) {
      if (e && e.data && e.data.type === 'zalo-oauth') {
        this.$vs.notify({ title: e.data.ok ? 'Thành công' : 'Lỗi', text: e.data.ok ? 'Đã liên kết Zalo OA' : 'Liên kết OA thất bại', color: e.data.ok ? 'success' : 'danger' })
        this.load()
      }
    },
    refreshToken() { this.busy = true; axios.p('/api/zalo/oauth/refresh').then(res => { this.notify(res); this.load() }).finally(() => { this.busy = false }) },
    saveManual() {
      this.busy = true
      axios.p('/api/zalo/oauth/manual-token', { refresh_token: this.manual.token }).then(res => {
        if (this.notify(res)) { this.manual = { open: false, token: '' }; this.load() }
      }).finally(() => { this.busy = false })
    },
    disconnect() {
      this.$vs.dialog({
        type: 'confirm', color: 'danger', title: 'Ngắt liên kết OA',
        text: 'Hệ thống sẽ ngừng gửi/nhận tin qua OA và quay về gửi link thủ công. Dữ liệu liên kết phụ huynh vẫn được giữ.',
        acceptText: 'Ngắt liên kết', cancelText: 'Hủy',
        accept: () => axios.p('/api/zalo/oauth/disconnect').then(res => { this.notify(res); this.load() })
      })
    },
    sync() {
      this.busy = true
      axios.p('/api/zalo/followers/sync').then(res => { this.notify(res); this.load() }).finally(() => { this.busy = false })
    },
    saveOptions() {
      this.busy = true
      axios.p('/api/zalo/settings/save', { options: this.opt }).then(res => this.notify(res)).finally(() => { this.busy = false })
    },
    testZns() {
      axios.p('/api/zalo/settings/save', { options: this.opt }).then(() => axios.p('/api/zalo/zns/test', { phone: this.testPhone })).then(res => this.notify(res))
    },
    searchUsers(q) {
      clearTimeout(this._ut)
      this._ut = setTimeout(() => {
        this.userLoading = true
        axios.p('/api/zalo/members/users', { keyword: q || '' }).then(res => {
          this.userOptions = ((res.data && res.data.data) || []).map(u => ({ id: u.id, label: `${u.name}${u.hrm_id ? ' · ' + u.hrm_id : ''}${u.roles ? ' (' + u.roles + ')' : ''}` }))
        }).finally(() => { this.userLoading = false })
      }, 300)
    },
    openMember(m) {
      this.memberForm = m
        ? { open: true, edit: true, user: { id: m.user_id, label: m.name }, oa_role: Number(m.oa_role) }
        : { open: true, edit: false, user: null, oa_role: 1 }
      if (!m) this.searchUsers('')
    },
    saveMember() {
      this.busy = true
      axios.p('/api/zalo/members/save', { user_id: this.memberForm.user.id, oa_role: this.memberForm.oa_role }).then(res => {
        if (this.notify(res)) { this.memberForm.open = false; this.loadMembers() }
      }).finally(() => { this.busy = false })
    },
    revoke(m) {
      this.$vs.dialog({
        type: 'confirm', color: 'danger', title: 'Thu hồi quyền Zalo OA',
        text: `Thu hồi quyền của ${m.name}?` + (m.followers > 0 ? ` Người này đang phụ trách ${m.followers} hội thoại – nên bàn giao trước.` : ''),
        acceptText: 'Thu hồi', cancelText: 'Hủy',
        accept: () => axios.p('/api/zalo/members/revoke', { user_id: m.user_id }).then(res => { this.notify(res); this.loadMembers() })
      })
    },
    openHandover(fromId) {
      this.hand = { open: true, from: fromId ? this.fromOptions.find(x => x.id == fromId) || null : null, to: null, note: '', revoke: true }
      this.searchUsers('')
    },
    doHandover() {
      this.busy = true
      axios.p('/api/zalo/handover', { from_user_id: this.hand.from.id, to_user_id: this.hand.to.id, note: this.hand.note, revoke_from: this.hand.revoke ? 1 : 0 }).then(res => {
        if (this.notify(res)) { this.hand.open = false; this.loadMembers(); this.load() }
      }).finally(() => { this.busy = false })
    }
  }
}
</script>

<style>
#zalo-settings .zs-empty { padding: 48px 24px; text-align: center; color: #475569; font-size: 14px; }
#zalo-settings .zs-empty > i { font-size: 40px; color: #0068ff; }
#zalo-settings .zs-empty h3 { font-size: 19px; font-weight: 800; color: #0f172a; margin: 10px 0 6px; }
#zalo-settings .zs-empty pre { display: inline-block; text-align: left; background: #0f172a; color: #e2e8f0; padding: 14px 18px; border-radius: 10px; font-size: 13px; margin-top: 14px; }
#zalo-settings .zs-banner { display: flex; align-items: center; gap: 24px; padding: 18px 22px; flex-wrap: wrap; background: linear-gradient(120deg, #eff6ff 0%, #ffffff 60%); }
#zalo-settings .zs-banner__oa { display: flex; align-items: center; gap: 14px; flex: 1; min-width: 300px; }
#zalo-settings .zs-avatar { width: 56px; height: 56px; border-radius: 50%; object-fit: cover; border: 2px solid #bfdbfe; }
#zalo-settings .zs-avatar--ph { display: inline-flex; align-items: center; justify-content: center; background: #0068ff; color: #fff; font-size: 26px; }
#zalo-settings .zs-banner__name { font-size: 18px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
#zalo-settings .zs-banner__meta { display: flex; flex-wrap: wrap; gap: 14px; font-size: 13px; color: #64748b; margin-top: 4px; }
#zalo-settings .zs-banner__meta i { margin-right: 4px; }
#zalo-settings .zs-kpis { display: flex; gap: 10px; }
#zalo-settings .zs-kpi { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 8px 16px; text-align: center; min-width: 110px; }
#zalo-settings .zs-kpi b { display: block; font-size: 20px; color: #0068ff; }
#zalo-settings .zs-kpi span { font-size: 13px; color: #64748b; white-space: nowrap; }
#zalo-settings .zs-banner__acts { display: flex; gap: 8px; flex-wrap: wrap; }
#zalo-settings .zs-tabs { margin: 16px 0; }
#zalo-settings .zs-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; align-items: start; }
@media (max-width: 1100px) { #zalo-settings .zs-grid { grid-template-columns: 1fr; } }
#zalo-settings .zs-card { padding: 18px 20px; }
#zalo-settings .zs-card__title { font-size: 16px; font-weight: 800; color: #0f172a; margin-bottom: 12px; display: flex; gap: 8px; align-items: center; }
#zalo-settings .zs-card__title i { color: #0068ff; }
#zalo-settings .zs-checks { list-style: none; padding: 0; margin: 0 0 12px; }
#zalo-settings .zs-checks li { font-size: 14px; padding: 6px 0; display: flex; gap: 8px; align-items: flex-start; }
#zalo-settings .zs-checks li.is-ok i { color: #16a34a; }
#zalo-settings .zs-checks li.is-warn { color: #b45309; }
#zalo-settings .zs-token { margin-bottom: 12px; grid-template-columns: repeat(3, minmax(0, 1fr)) !important; }
#zalo-settings .zs-row-btns { display: flex; gap: 8px; flex-wrap: wrap; }
#zalo-settings .zs-danger { color: #dc2626 !important; }
#zalo-settings .zs-copy { display: flex; gap: 6px; margin-bottom: 12px; }
#zalo-settings .zs-copy .ev-input { flex: 1; }
#zalo-settings .zs-copy input[readonly] { background: #f8fafc; }
#zalo-settings .zs-sep { font-size: 14px; font-weight: 700; color: #334155; margin: 16px 0 8px; padding-top: 12px; border-top: 1px dashed #cbd5e1; }
#zalo-settings .zs-vars { font-weight: 500; color: #7367f0; font-size: 13px; margin-left: 6px; }
#zalo-settings .zs-save { grid-column: 1 / -1; display: flex; justify-content: flex-end; }
#zalo-settings .zs-alert { display: flex; gap: 10px; padding: 12px 16px; border-radius: 10px; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; font-size: 14px; margin-bottom: 14px; }
#zalo-settings .zs-alert > i { font-size: 18px; }
#zalo-settings .zs-orphan { margin-left: 10px; white-space: nowrap; }
#zalo-settings .zs-roles { font-size: 13px; color: #475569; max-width: 220px; }
#zalo-settings .zs-unread { display: block; font-size: 13px; color: #dc2626; font-weight: 600; white-space: nowrap; }
#zalo-settings .zs-off td { color: #94a3b8; }
#zalo-settings .zs-acts { white-space: nowrap; }
#zalo-settings .zs-mini { margin-left: 6px; padding: 2px 8px; }
#zalo-settings .nowrap, #zalo-settings .ev-badge { white-space: nowrap !important; }
.zs-textarea { height: auto !important; padding: 10px 12px !important; line-height: 1.55; resize: vertical; margin-bottom: 12px; font-size: 14px; font-family: inherit; }
.zs-mono { font-family: Menlo, Consolas, monospace; font-size: 13px !important; }
.zs-hint { font-size: 13.5px; color: #475569; background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 10px; padding: 10px 12px; line-height: 1.55; }
.zs-check { display: flex; align-items: flex-start; gap: 8px; font-size: 14px; font-weight: 600; color: #334155; cursor: pointer; margin-bottom: 12px; }
.zs-check input { width: 18px; height: 18px; accent-color: #7367f0; cursor: pointer; margin-top: 2px; flex-shrink: 0; }
.zs-roles-pick { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.zs-radio { border: 1.5px solid #cbd5e1; border-radius: 12px; padding: 12px; cursor: pointer; background: #fff; display: flex; flex-direction: column; gap: 4px; font-size: 14px; }
.zs-radio input { display: none; }
.zs-radio span { font-size: 13px; color: #64748b; }
.zs-radio.is-on { border: 2px solid #7367f0; background: rgba(115, 103, 240, 0.06); }
</style>
