<template>
  <div id="zalo-inbox" class="ev-page">
    <div v-if="loaded && !status.enabled" class="ev-card zi-empty">
      <i class="feather icon-message-circle"></i>
      <h3>Chưa bật tích hợp Zalo OA</h3>
      <p>Liên hệ quản trị hệ thống để cấu hình Zalo OA.</p>
    </div>
    <div v-else-if="loaded && !status.role" class="ev-card zi-empty">
      <i class="feather icon-lock"></i>
      <h3>Bạn chưa được phân quyền Zalo OA</h3>
      <p>Liên hệ quản trị OA để được cấp quyền Nhân viên OA.</p>
    </div>

    <div v-else-if="loaded" class="zi-layout" :class="{ 'has-info': current }">
      <!-- ============ DANH SÁCH HỘI THOẠI ============ -->
      <div class="ev-card zi-side">
        <div class="zi-side__head">
          <div class="zi-oa">
            <img v-if="status.oa && status.oa.avatar" :src="status.oa.avatar" alt="" />
            <span v-else class="zi-oa__ph"><i class="feather icon-message-circle"></i></span>
            <div>
              <div class="zi-oa__name">{{ (status.oa && status.oa.name) || 'Zalo OA' }}</div>
              <div class="zi-oa__sub">
                <span class="ev-badge no-dot" :class="status.connected ? 'ev-badge--success' : 'ev-badge--warning'">{{ status.connected ? 'Đang kết nối' : 'Chưa liên kết OA' }}</span>
              </div>
            </div>
          </div>
          <div class="zi-tabs">
            <button v-for="t in tabList" :key="t.key" class="zi-tab" :class="{ 'is-active': tab === t.key }" @click="setTab(t.key)">
              {{ t.label }}<span v-if="t.count" class="zi-tab__n">{{ t.count }}</span>
            </button>
          </div>
          <div class="ev-search">
            <i class="feather icon-search"></i>
            <input v-model="keyword" class="ev-input" placeholder="Tên Zalo, phụ huynh, SĐT..." @keyup.enter="loadList(1)" />
          </div>
        </div>
        <div class="zi-list">
          <div v-if="listLoading" class="ev-state"><div class="ev-spinner"></div>Đang tải...</div>
          <div v-else-if="!rows.length" class="ev-state"><i class="feather icon-inbox"></i><div class="ev-state__sub">Chưa có hội thoại</div></div>
          <div v-for="f in rows" :key="f.id" class="zi-item" :class="{ 'is-active': current && current.id == f.id }" @click="open(f)">
            <label v-if="isAdmin" class="zi-item__pick" @click.stop><input v-model="picked" type="checkbox" :value="f.id" /></label>
            <img v-if="f.avatar" :src="f.avatar" class="zi-av" alt="" />
            <span v-else class="zi-av zi-av--ph">{{ initials(f.display_name) }}</span>
            <div class="zi-item__main">
              <div class="zi-item__top">
                <span class="zi-item__name">{{ f.display_name || 'Người dùng Zalo' }}</span>
                <span class="zi-item__time">{{ ago(f.last_message_at) }}</span>
              </div>
              <div class="zi-item__parent">
                <template v-if="f.parent_id"><i class="feather icon-link-2"></i>{{ f.parent_name }}</template>
                <span v-else class="zi-unlinked">Chưa liên kết{{ f.suggest_phone ? ' · có gợi ý' : '' }}</span>
                <span v-if="f.is_follower != 1" class="zi-unfollow">Bỏ quan tâm</span>
              </div>
              <div class="zi-item__last">
                <span>{{ f.last_message || '—' }}</span>
                <b v-if="f.unread > 0" class="zi-badge">{{ f.unread }}</b>
              </div>
              <div v-if="isAdmin && tab !== 'mine'" class="zi-item__owner"><i class="feather icon-user"></i>{{ f.owner_name || 'Chưa phân công' }}</div>
            </div>
          </div>
        </div>
        <div v-if="isAdmin && picked.length" class="zi-bulk">
          <span>Đã chọn {{ picked.length }}</span>
          <button class="ev-btn ev-btn--primary ev-btn--sm" @click="openAssign(picked)"><i class="feather icon-user-check"></i>Phân công</button>
        </div>
        <div v-if="total > limit" class="zi-pager">
          <button class="ev-btn ev-btn--ghost ev-btn--sm" :disabled="page <= 1" @click="loadList(page - 1)"><i class="feather icon-chevron-left"></i></button>
          <span>{{ page }} / {{ Math.ceil(total / limit) }}</span>
          <button class="ev-btn ev-btn--ghost ev-btn--sm" :disabled="page >= Math.ceil(total / limit)" @click="loadList(page + 1)"><i class="feather icon-chevron-right"></i></button>
        </div>
      </div>

      <!-- ============ HỘI THOẠI ============ -->
      <div class="ev-card zi-chat">
        <div v-if="!current" class="zi-chat__empty"><i class="feather icon-message-square"></i>Chọn một hội thoại để xem</div>
        <template v-else>
          <div class="zi-chat__head">
            <img v-if="current.avatar" :src="current.avatar" class="zi-av zi-av--lg" alt="" />
            <span v-else class="zi-av zi-av--lg zi-av--ph">{{ initials(current.display_name) }}</span>
            <div class="zi-chat__who">
              <div class="zi-chat__name">{{ current.display_name || 'Người dùng Zalo' }}</div>
              <div class="zi-chat__meta">
                <span v-if="current.phone"><i class="feather icon-phone"></i>{{ current.phone }} (chia sẻ)</span>
                <span><i class="feather icon-user"></i>Phụ trách: {{ current.owner_name || 'Chưa phân công' }}</span>
                <span class="ev-badge no-dot" :class="thread.in_window ? 'ev-badge--success' : 'ev-badge--gray'" :title="'Zalo chỉ cho gửi tin tư vấn trong 7 ngày kể từ lần phụ huynh tương tác gần nhất'">{{ thread.in_window ? 'Trong khung 7 ngày' : 'Ngoài khung 7 ngày' }}</span>
              </div>
            </div>
            <button v-if="isAdmin" class="ev-btn ev-btn--ghost ev-btn--sm" @click="openAssign([current.id])"><i class="feather icon-user-check"></i>Phân công</button>
          </div>

          <div ref="msgs" class="zi-msgs">
            <div v-if="threadLoading" class="ev-state"><div class="ev-spinner"></div></div>
            <div v-for="m in thread.messages" :key="m.id" class="zi-msg" :class="msgClass(m)">
              <div class="zi-bubble">
                <div class="zi-bubble__text">{{ m.content }}</div>
                <div class="zi-bubble__meta">
                  <span v-if="m.channel === 'zns'" class="zi-tag">ZNS</span>
                  <span v-if="m.ref_type === 'lesson_report'" class="zi-tag">Nhận xét tuần</span>
                  <span v-if="m.sent_by_name">{{ m.sent_by_name }} · </span>{{ fmtTime(m.created_at) }}
                  <span v-if="m.status == 2" class="zi-err" :title="m.error"><i class="feather icon-alert-circle"></i>{{ m.error }}</span>
                </div>
              </div>
            </div>
          </div>

          <div class="zi-reply">
            <textarea v-model="replyText" class="ev-input" rows="2" :placeholder="status.connected ? 'Nhập tin nhắn gửi phụ huynh (Ctrl + Enter để gửi)...' : 'Chưa liên kết OA'" :disabled="!status.connected" @keydown.ctrl.enter="send" @keydown.meta.enter="send"></textarea>
            <button class="ev-btn ev-btn--primary" :disabled="!replyText.trim() || sending || !status.connected" @click="send"><i class="feather icon-send"></i>Gửi</button>
          </div>
        </template>
      </div>

      <!-- ============ LIÊN KẾT PHỤ HUYNH ============ -->
      <div v-if="current" class="ev-card zi-info">
        <h4 class="zi-info__title"><i class="feather icon-link-2"></i>Phụ huynh liên kết</h4>
        <template v-if="thread.parent">
          <div class="zi-parent">
            <div class="ev-strong">{{ thread.parent.name }}</div>
            <div class="ev-person__meta">{{ thread.parent.mobile_1 }}</div>
            <div class="zi-parent__st"><i class="feather icon-users"></i>{{ thread.parent.students || 'Chưa có học sinh' }}</div>
            <div class="zi-parent__by">Liên kết bằng {{ methodText(current.link_method) }} · {{ fmtTime(current.linked_at) }}</div>
          </div>
          <div class="zi-info__btns">
            <router-link class="ev-btn ev-btn--ghost ev-btn--sm" :to="'/crm/parent/' + thread.parent.id + '/detail'"><i class="feather icon-external-link"></i>Hồ sơ</router-link>
            <button class="ev-btn ev-btn--ghost ev-btn--sm zi-danger" @click="unlink"><i class="feather icon-x"></i>Huỷ liên kết</button>
          </div>
        </template>
        <template v-else>
          <div class="zi-warn">Tài khoản Zalo này chưa gắn với phụ huynh nào nên chưa nhận được nhận xét học tập.</div>
          <div v-if="thread.suggest.length" class="zi-suggest">
            <div class="ev-field__label">Gợi ý theo SĐT {{ current.suggest_phone || current.phone }}</div>
            <div v-for="p in thread.suggest" :key="p.id" class="zi-suggest__item">
              <div><div class="ev-strong">{{ p.name }}</div><div class="ev-person__meta">{{ p.students || '—' }}</div></div>
              <button class="ev-btn ev-btn--primary ev-btn--sm" @click="link(p.id)">Xác nhận</button>
            </div>
          </div>
          <label class="ev-field__label">Tìm phụ huynh trên CRM</label>
          <multiselect v-model="parentPick" :options="parentOptions" label="label" track-by="id" placeholder="Tên hoặc SĐT phụ huynh..." :internal-search="false"
            :loading="parentLoading" selectLabel="" deselectLabel="" @search-change="searchParents" />
          <div class="zi-info__btns">
            <button class="ev-btn ev-btn--primary ev-btn--sm" :disabled="!parentPick" @click="link(parentPick.id)"><i class="feather icon-link"></i>Liên kết thủ công</button>
            <button class="ev-btn ev-btn--ghost ev-btn--sm" :disabled="!status.connected" @click="requestInfo"><i class="feather icon-smartphone"></i>Xin chia sẻ SĐT</button>
          </div>
        </template>
      </div>
    </div>

    <!-- Popup phân công -->
    <vs-popup class="ev-modal ev-page" title="Phân công người phụ trách" :active.sync="assign.open">
      <label class="ev-field__label">Nhân viên phụ trách {{ assign.ids.length }} hội thoại</label>
      <multiselect v-model="assign.user" :options="memberOptions" label="label" track-by="id" placeholder="Chọn nhân viên OA" selectLabel="" deselectLabel="" />
      <div class="ev-modal__foot">
        <button class="ev-btn ev-btn--ghost" @click="doAssign(0)">Bỏ phân công</button>
        <button class="ev-btn ev-btn--primary" :disabled="!assign.user" @click="doAssign(assign.user.id)"><i class="feather icon-check"></i>Phân công</button>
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
  name: 'ZaloInbox',
  components: { multiselect },
  data() {
    return {
      loaded: false,
      status: {},
      tab: 'mine',
      keyword: '',
      rows: [],
      total: 0,
      page: 1,
      limit: 30,
      counts: {},
      isAdmin: false,
      listLoading: false,
      current: null,
      thread: { messages: [], parent: null, suggest: [], in_window: false },
      threadLoading: false,
      replyText: '',
      sending: false,
      parentPick: null,
      parentOptions: [],
      parentLoading: false,
      picked: [],
      assign: { open: false, ids: [], user: null },
      memberOptions: [],
      timer: null
    }
  },
  computed: {
    tabList() {
      const c = this.counts || {}
      const list = [{ key: 'mine', label: 'Của tôi', count: Number(c.mine_unread || 0) }]
      if (this.isAdmin) {
        list.push({ key: 'unassigned', label: 'Chưa phân công', count: Number(c.unassigned || 0) })
        list.push({ key: 'unlinked', label: 'Chưa liên kết', count: Number(c.unlinked || 0) })
        list.push({ key: 'all', label: 'Tất cả', count: 0 })
      }
      return list
    }
  },
  created() {
    axios.g('/api/zalo/status').then(res => {
      this.status = (res.data && res.data.data) || {}
      this.loaded = true
      if (this.status.enabled && this.status.role) {
        this.isAdmin = this.status.role >= 2
        this.loadList(1)
        // Làm mới định kỳ để thấy tin nhắn mới từ webhook
        this.timer = setInterval(() => { this.loadList(this.page, true); if (this.current) this.loadThread(true) }, 20000)
      }
    })
  },
  beforeDestroy() { clearInterval(this.timer) },
  methods: {
    initials(n) { return (n || 'Z').trim().split(/\s+/).slice(-1)[0].charAt(0).toUpperCase() },
    ago(d) {
      if (!d) return ''
      const m = moment(d)
      if (m.isSame(moment(), 'day')) return m.format('HH:mm')
      return m.isSame(moment(), 'year') ? m.format('DD/MM') : m.format('DD/MM/YY')
    },
    fmtTime(d) { return d ? moment(d).format('HH:mm DD/MM/YYYY') : '' },
    methodText(m) { return { code: 'mã liên kết', shared_phone: 'SĐT chia sẻ', manual: 'thủ công' }[m] || m || '—' },
    msgClass(m) {
      if (m.msg_type === 'event' || m.msg_type === 'submit_info') return 'is-event'
      return m.direction == 1 ? 'is-in' : 'is-out'
    },
    notify(res) {
      const d = (res && res.data) || {}
      this.$vs.notify({ title: d.status == 1 ? 'Thành công' : 'Lỗi', text: d.message || (d.status == 1 ? 'OK' : 'Có lỗi xảy ra'), color: d.status == 1 ? 'success' : 'danger', time: d.status == 1 ? 3000 : 6000 })
      return d.status == 1
    },
    setTab(t) { this.tab = t; this.picked = []; this.loadList(1) },
    loadList(page, silent) {
      if (!silent) this.listLoading = true
      axios.p('/api/zalo/followers', { tab: this.tab, keyword: this.keyword, page }).then(res => {
        const d = res.data || {}
        if (d.status != 1) return
        Object.assign(this, { rows: d.data.rows, total: d.data.total, page: d.data.page, limit: d.data.limit, counts: d.data.counts, isAdmin: d.data.is_admin })
        if (this.current) {
          const f = this.rows.find(r => r.id == this.current.id)
          if (f) this.current = Object.assign({}, this.current, f)
        }
      }).finally(() => { this.listLoading = false })
    },
    open(f) {
      this.current = f
      this.parentPick = null
      this.thread = { messages: [], parent: null, suggest: [], in_window: false }
      this.loadThread()
    },
    loadThread(silent) {
      if (!silent) this.threadLoading = true
      const id = this.current.id
      axios.g(`/api/zalo/followers/${id}/messages`).then(res => {
        const d = res.data || {}
        if (d.status != 1 || !this.current || this.current.id != id) return
        const grew = d.data.messages.length !== this.thread.messages.length
        this.thread = d.data
        this.current = Object.assign({}, this.current, d.data.follower, { owner_name: this.current.owner_name, unread: 0 })
        const row = this.rows.find(r => r.id == id)
        if (row) row.unread = 0
        if (grew || !silent) this.$nextTick(() => { const el = this.$refs.msgs; if (el) el.scrollTop = el.scrollHeight })
      }).finally(() => { this.threadLoading = false })
    },
    send() {
      const text = this.replyText.trim()
      if (!text || this.sending) return
      this.sending = true
      axios.p('/api/zalo/followers/reply', { follower_id: this.current.id, text }).then(res => {
        const d = res.data || {}
        if (d.status == 1) this.replyText = ''
        else this.notify(res)
        this.loadThread(true)
        this.loadList(this.page, true)
      }).finally(() => { this.sending = false })
    },
    searchParents(q) {
      clearTimeout(this._pt)
      if (!q || q.length < 2) return
      this._pt = setTimeout(() => {
        this.parentLoading = true
        axios.p('/api/zalo/parents/search', { keyword: q }).then(res => {
          this.parentOptions = ((res.data && res.data.data) || []).map(p => ({ id: p.id, label: `${p.name} · ${p.mobile_1 || ''}${p.students ? ' – HS: ' + p.students : ''}` }))
        }).finally(() => { this.parentLoading = false })
      }, 300)
    },
    link(parentId) {
      axios.p('/api/zalo/followers/link', { follower_id: this.current.id, parent_id: parentId }).then(res => {
        if (this.notify(res)) { this.loadThread(); this.loadList(this.page, true) }
      })
    },
    unlink() {
      this.$vs.dialog({
        type: 'confirm', color: 'danger', title: 'Huỷ liên kết', text: 'Tài khoản Zalo này sẽ không nhận nhận xét của học sinh nữa?',
        acceptText: 'Huỷ liên kết', cancelText: 'Đóng',
        accept: () => axios.p('/api/zalo/followers/unlink', { follower_id: this.current.id }).then(res => { if (this.notify(res)) { this.loadThread(); this.loadList(this.page, true) } })
      })
    },
    requestInfo() {
      axios.p('/api/zalo/followers/request-info', { follower_id: this.current.id }).then(res => { this.notify(res); this.loadThread(true) })
    },
    openAssign(ids) {
      this.assign = { open: true, ids: ids.slice(), user: null }
      axios.g('/api/zalo/members').then(res => {
        const rows = (res.data && res.data.data && res.data.data.rows) || []
        this.memberOptions = rows.filter(m => m.status == 1).map(m => ({ id: m.user_id, label: `${m.name} (${m.followers} hội thoại)` }))
      })
    },
    doAssign(userId) {
      axios.p('/api/zalo/followers/assign', { follower_ids: this.assign.ids, user_id: userId }).then(res => {
        if (this.notify(res)) { this.assign.open = false; this.picked = []; this.loadList(this.page) }
      })
    }
  }
}
</script>

<style>
#zalo-inbox .zi-empty { padding: 48px 24px; text-align: center; font-size: 14px; color: #475569; }
#zalo-inbox .zi-empty > i { font-size: 40px; color: #0068ff; }
#zalo-inbox .zi-empty h3 { font-size: 19px; font-weight: 800; color: #0f172a; margin: 10px 0 6px; }
#zalo-inbox .zi-layout { display: grid; grid-template-columns: 340px minmax(0, 1fr); gap: 14px; height: calc(100vh - 190px); min-height: 560px; }
#zalo-inbox .zi-layout.has-info { grid-template-columns: 340px minmax(0, 1fr) 300px; }
@media (max-width: 1280px) { #zalo-inbox .zi-layout, #zalo-inbox .zi-layout.has-info { grid-template-columns: 300px minmax(0, 1fr); } #zalo-inbox .zi-info { grid-column: 1 / -1; } }
#zalo-inbox .zi-side { display: flex; flex-direction: column; min-height: 0; overflow: hidden; }
#zalo-inbox .zi-side__head { padding: 14px; border-bottom: 1px solid #e2e8f0; display: flex; flex-direction: column; gap: 10px; }
#zalo-inbox .zi-oa { display: flex; align-items: center; gap: 10px; }
#zalo-inbox .zi-oa img, #zalo-inbox .zi-oa__ph { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; }
#zalo-inbox .zi-oa__ph { display: inline-flex; align-items: center; justify-content: center; background: #0068ff; color: #fff; font-size: 18px; }
#zalo-inbox .zi-oa__name { font-size: 15px; font-weight: 800; color: #0f172a; }
#zalo-inbox .zi-tabs { display: flex; gap: 4px; flex-wrap: wrap; }
#zalo-inbox .zi-tab { border: 1.5px solid #cbd5e1; background: #fff; border-radius: 999px; padding: 4px 12px; font-size: 13px; font-weight: 600; color: #475569; cursor: pointer; white-space: nowrap; }
#zalo-inbox .zi-tab.is-active { border-color: #0068ff; background: #eff6ff; color: #0068ff; }
#zalo-inbox .zi-tab__n { margin-left: 6px; background: #ef4444; color: #fff; border-radius: 999px; padding: 0 7px; font-size: 13px; }
#zalo-inbox .zi-list { flex: 1; overflow-y: auto; padding: 6px; }
#zalo-inbox .zi-item { display: flex; gap: 10px; padding: 10px; border-radius: 10px; cursor: pointer; border: 1.5px solid transparent; align-items: flex-start; }
#zalo-inbox .zi-item:hover { background: #f8fafc; }
#zalo-inbox .zi-item.is-active { background: #eff6ff; border-color: #93c5fd; }
#zalo-inbox .zi-item__pick { padding-top: 12px; }
#zalo-inbox .zi-item__pick input { width: 16px; height: 16px; accent-color: #7367f0; }
#zalo-inbox .zi-av { width: 42px; height: 42px; border-radius: 50%; object-fit: cover; flex-shrink: 0; }
#zalo-inbox .zi-av--lg { width: 48px; height: 48px; }
#zalo-inbox .zi-av--ph { display: inline-flex; align-items: center; justify-content: center; background: #dbeafe; color: #1d4ed8; font-weight: 800; font-size: 16px; }
#zalo-inbox .zi-item__main { flex: 1; min-width: 0; }
#zalo-inbox .zi-item__top { display: flex; justify-content: space-between; gap: 6px; }
#zalo-inbox .zi-item__name { font-size: 14px; font-weight: 700; color: #0f172a; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
#zalo-inbox .zi-item__time { font-size: 13px; color: #94a3b8; white-space: nowrap; }
#zalo-inbox .zi-item__parent { font-size: 13px; color: #0f766e; display: flex; gap: 6px; align-items: center; white-space: nowrap; overflow: hidden; }
#zalo-inbox .zi-unlinked { color: #b45309; }
#zalo-inbox .zi-unfollow { color: #dc2626; }
#zalo-inbox .zi-item__last { display: flex; justify-content: space-between; gap: 6px; font-size: 13px; color: #64748b; }
#zalo-inbox .zi-item__last span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
#zalo-inbox .zi-item__owner { font-size: 13px; color: #7367f0; white-space: nowrap; }
#zalo-inbox .zi-badge { background: #ef4444; color: #fff; border-radius: 999px; padding: 0 7px; font-size: 13px; }
#zalo-inbox .zi-bulk, #zalo-inbox .zi-pager { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 10px 14px; border-top: 1px solid #e2e8f0; font-size: 14px; }
#zalo-inbox .zi-chat { display: flex; flex-direction: column; min-height: 0; overflow: hidden; }
#zalo-inbox .zi-chat__empty { margin: auto; color: #94a3b8; font-size: 15px; display: flex; flex-direction: column; align-items: center; gap: 8px; }
#zalo-inbox .zi-chat__empty i { font-size: 36px; }
#zalo-inbox .zi-chat__head { display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-bottom: 1px solid #e2e8f0; }
#zalo-inbox .zi-chat__who { flex: 1; min-width: 0; }
#zalo-inbox .zi-chat__name { font-size: 16px; font-weight: 800; color: #0f172a; }
#zalo-inbox .zi-chat__meta { display: flex; flex-wrap: wrap; gap: 12px; font-size: 13px; color: #64748b; align-items: center; }
#zalo-inbox .zi-chat__meta i { margin-right: 4px; }
#zalo-inbox .zi-msgs { flex: 1; overflow-y: auto; padding: 16px; background: #f1f5f9; display: flex; flex-direction: column; gap: 8px; }
#zalo-inbox .zi-msg { display: flex; }
#zalo-inbox .zi-msg.is-out { justify-content: flex-end; }
#zalo-inbox .zi-msg.is-event { justify-content: center; }
#zalo-inbox .zi-bubble { max-width: 72%; background: #fff; border-radius: 14px; padding: 8px 12px; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06); }
#zalo-inbox .zi-msg.is-out .zi-bubble { background: #dbeafe; }
#zalo-inbox .zi-msg.is-event .zi-bubble { background: transparent; box-shadow: none; text-align: center; color: #64748b; }
#zalo-inbox .zi-bubble__text { font-size: 14px; color: #0f172a; white-space: pre-wrap; word-break: break-word; }
#zalo-inbox .zi-msg.is-event .zi-bubble__text { font-size: 13px; color: #64748b; font-style: italic; }
#zalo-inbox .zi-bubble__meta { font-size: 13px; color: #94a3b8; margin-top: 2px; display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
#zalo-inbox .zi-tag { background: #ede9fe; color: #6d28d9; border-radius: 6px; padding: 0 6px; font-weight: 600; white-space: nowrap; }
#zalo-inbox .zi-err { color: #dc2626; }
#zalo-inbox .zi-reply { display: flex; gap: 8px; padding: 12px; border-top: 1px solid #e2e8f0; align-items: flex-end; }
#zalo-inbox .zi-reply textarea { flex: 1; height: auto !important; resize: none; padding: 8px 12px !important; font-size: 14px; font-family: inherit; }
#zalo-inbox .zi-reply textarea:disabled { background: #f1f5f9; border: 1px dashed #cbd5e1; color: #94a3b8; cursor: not-allowed; }
#zalo-inbox .zi-info { padding: 16px; overflow-y: auto; }
#zalo-inbox .zi-info__title { font-size: 15px; font-weight: 800; color: #0f172a; margin-bottom: 12px; display: flex; gap: 8px; align-items: center; }
#zalo-inbox .zi-info__title i { color: #0068ff; }
#zalo-inbox .zi-parent { background: #f0fdfa; border: 1px solid #99f6e4; border-radius: 12px; padding: 12px; font-size: 14px; }
#zalo-inbox .zi-parent__st { margin-top: 6px; color: #0f766e; font-size: 13px; }
#zalo-inbox .zi-parent__by { margin-top: 6px; color: #64748b; font-size: 13px; }
#zalo-inbox .zi-info__btns { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 10px; }
#zalo-inbox .zi-danger { color: #dc2626 !important; }
#zalo-inbox .zi-warn { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; border-radius: 10px; padding: 10px 12px; font-size: 13.5px; margin-bottom: 12px; }
#zalo-inbox .zi-suggest { margin-bottom: 12px; }
#zalo-inbox .zi-suggest__item { display: flex; justify-content: space-between; align-items: center; gap: 8px; padding: 8px 10px; border: 1.5px solid #c7d2fe; border-radius: 10px; margin-top: 6px; font-size: 14px; }
#zalo-inbox .ev-badge { white-space: nowrap !important; }
</style>
