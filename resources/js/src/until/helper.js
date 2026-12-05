function checkPermission(user, permission) {
  if (typeof user.permissions !== 'undefined') {
    // permission là mảng → có 1 trong các quyền là được
    if (Array.isArray(permission)) return permission.some(p => user.permissions.indexOf(p) != -1)
    return user.permissions.indexOf(permission) != -1
  } else {
    return false
  }
}

const vld = {
  email: (str) => {
    // const pattern = /^\w+([\.-]?\w+)*@\w+([\.-]?\w+)*(\.\w{2,3})+$/
    const pattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
    return pattern.test(str)
  },
  null: (str) => {
    const pattern = /\S+/
    return pattern.test(str)
  },
  num: (str) => {
    // const pattern = /^\d+$/
    const pattern = /^-?\d+\.?\d*$/
    return pattern.test(str)
  },
  cc: (str) => {
    const pattern = /^(?:4[0-9]{12}(?:[0-9]{3})?|5[1-5][0-9]{14}|(222[1-9]|22[3-9][0-9]|2[3-6][0-9]{2}|27[01][0-9]|2720)[0-9]{12}|6(?:011|5[0-9][0-9])[0-9]{12}|3[47][0-9]{13}|3(?:0[0-5]|[68][0-9])[0-9]{11}|(?:2131|1800|35\d{3})\d{11}|62[0-9]{14})$/
    return pattern.test(str)
  },
  visa: (str) => {
    const pattern = /^(?:4[0-9]{12}(?:[0-9]{3})?)$/
    return pattern.test(str)
  },
  master: (str) => {
    const pattern = /^(?:5[1-5][0-9]{14})$/
    return pattern.test(str)
  },
  amex: (str) => {
    const pattern = /^(?:3[47][0-9]{13})$/
    return pattern.test(str)
  },
  discover: (str) => {
    const pattern = /^(?:6(?:011|5[0-9][0-9])[0-9]{12})$/
    return pattern.test(str)
  },
  same: (str1, str2) => {
      return str1 === str2
  },
  phone(n) {
      const carriers = {
        '096': 'Viettel',
        '097': 'Viettel',
        '098': 'Viettel',
        '032': 'Viettel',
        '033': 'Viettel',
        '034': 'Viettel',
        '035': 'Viettel',
        '036': 'Viettel',
        '037': 'Viettel',
        '038': 'Viettel',
        '039': 'Viettel',
        '090': 'Mobifone',
        '093': 'Mobifone',
        '070': 'Mobifone',
        '071': 'Mobifone',
        '072': 'Mobifone',
        '076': 'Mobifone',
        '077': 'Mobifone',
        '078': 'Mobifone',
        '079': 'Mobifone',
        '091': 'Vinaphone',
        '094': 'Vinaphone',
        '081': 'Vinaphone',
        '082': 'Vinaphone',
        '083': 'Vinaphone',
        '084': 'Vinaphone',
        '085': 'Vinaphone',
        '087': 'Vinaphone',
        '089': 'Vinaphone',
        '059': 'Gmobile',
        '099': 'Gmobile',
        '092': 'Vietnamobile',
        '056': 'Vietnamobile',
        '058': 'Vietnamobile',
        '095': 'SFone'
      }    
      const reg = /^(^0[1|3|5|7|8|9])+([0-9]{7,9})$/
      if(!n){
        return ''
      }else{
        let resu = isNaN(n.toString()) ? '' : 'ok'
        resu = (reg.test(n)) ? resu : ''
        resu = n.length >= 11 ? '' : n.length <= 9 ? '' : resu
        resu = n.substr(0, 1) === '0' ? resu : ''
        const pr = n.substring(0,3)
        if (carriers.hasOwnProperty(pr)) {
          resu = resu == 'ok' ? carriers[pr] : ''
        }
        return resu
      }
  }
}
const is = {
  in: (obj, key) => obj && Array.isArray(obj) && key ? parseInt(obj.indexOf(key), 10) > -1 : false,
  obj: obj => typeof obj === 'object' && !Array.isArray(obj),
  arr: obj => Array.isArray(obj),
  has: (obj, key) => typeof obj === 'object' && !Array.isArray(obj) ? Object.hasOwnProperty.call(obj, key) : false,
  for: obj => Object.keys(obj)
}
function dateToString (data) {
  var date = new Date(data);
  const mm = date.getMonth() + 1
  const dd = date.getDate()
  const yyyy = date.getFullYear()
  return [yyyy, (mm > 9 ? '' : '0') + mm, (dd > 9 ? '' : '0') + dd].join('-')
}
function fmc (input) {
  let code = ''
  let drap = null
  let resp = {
    s: '',
    n: 0
  }
  if (!input || input.toString() === '' || input.toString() === '0') {
    resp.n = 0
    resp.s = '0'
  } else {
    drap = input.toString().replace(/[\D\s\._\-]+/g, "")
    drap = drap ? parseInt(drap, 10) : 0
    resp.n = drap
    resp.s = drap === 0 ? "0" : `${drap.toLocaleString( "en-US" )}`
  }
  return resp
}
const convertDateToString = date => date.getFullYear() + "-" + ((date.getMonth() > 8)?(date.getMonth() + 1):('0'+ '' + (date.getMonth() + 1))) + "-" + ((date.getDate() > 9)?date.getDate():('0'+ '' + (date.getDate())));
function isGreaterThan (_from, _to) {
  let _from_time = new Date(_from) // Y-m-d
  let _to_time = new Date(_to) // Y-m-d
  return (_from_time.getTime() > _to_time.getTime())?true:false
}

function getDateMonth(date) {
  let day =
    date instanceof Date && !isNaN(date.valueOf()) ? date : new Date();
  if (day instanceof Date && !isNaN(day.valueOf())) {
    var year = day.getFullYear();
    var month = (day.getMonth() + 1).toString();
    var formatedMonth = month.length === 1 ? "0" + month : month;
    return `${year}-${formatedMonth}`;
  }
  return "";
}
const statusOptionsCare = [
  {id:1,label:'Blank'},
  {id:2,label:'Thuê bao - Tắt máy - Sai số'},
  {id:3,label:'Location'},
  {id:4,label:'Máy bận - Không nghe máy'},
  {id:5,label:'KH hẹn gọi lại sau'},
  {id:6,label:'KH không phù hợp'},
  {id:7,label:'Không có con/Không có con trong độ tuổi học'},
  {id:8,label:'Lý do khác'},
  {id:9,label:'KH quan tâm cần follow update'},
  {id:10,label:'KH đồng ý đặt lịch checkin'},
  {id:11,label:'Danh sách đen'}
]
const levelOptionsParent = [
  {id:1,label:'1. KH mới'},
  {id:2,label:'2. KH Không nghe máy'},
  {id:3,label:'3. KH Thuê bao / Không đúng số'},
  {id:4,label:'4. Không đúng đối tượng / không gần cơ sở'},
  {id:5,label:'5. KH Bận, gọi lại sau'},
  {id:6,label:'6. KH Không có nhu cầu'},
  {id:7,label:'7. KH Tiếp tục chăm sóc (Quan tâm, cần follow)'},
  {id:8,label:'8. KH Hẹn lịch Checkin'},
  {id:9,label:'9. KH Đã đến Checkin'},
  {id:10,label:'10. KH Đã mua gói phí'},
  {id:11,label:'11. KH Đến hạn tái tục'},
  {id:12,label:'12. KH Danh sách đen'},
]

// Ngày sinh nhập tay: "2019" (chỉ năm), "dd/mm/yyyy", "d/m/yyyy", "dd-mm-yyyy", "dd.mm.yyyy", "yyyy-mm-dd".
// Trả về { date: 'YYYY-MM-DD', yearOnly: 0|1 } (chỉ năm => YYYY-01-01, yearOnly = 1),
// { date: '', yearOnly: 0 } nếu bỏ trống, null nếu sai định dạng.
function parseManualBirthday(str) {
  const v = (str || '').toString().trim()
  if (v === '') return { date: '', yearOnly: 0 }
  let d, m, y, yearOnly = 0
  let r
  if ((r = v.match(/^(\d{4})$/))) {
    y = +r[1]; m = 1; d = 1; yearOnly = 1
  } else if ((r = v.match(/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/))) {
    d = +r[1]; m = +r[2]; y = +r[3]
  } else if ((r = v.match(/^(\d{4})-(\d{1,2})-(\d{1,2})$/))) {
    y = +r[1]; m = +r[2]; d = +r[3]
  } else {
    return null
  }
  if (y < 1900 || y > new Date().getFullYear()) return null
  const dt = new Date(y, m - 1, d)
  if (dt.getFullYear() !== y || dt.getMonth() !== m - 1 || dt.getDate() !== d) return null
  if (dt > new Date()) return null
  return { date: `${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`, yearOnly }
}

// Hiển thị ngày sinh: chỉ năm => "2019", đầy đủ => "15/03/2019"
function formatBirthday(date, yearOnly) {
  const r = (date || '').toString().match(/^(\d{4})-(\d{2})-(\d{2})/)
  if (!r) return date || ''
  return +yearOnly === 1 ? r[1] : `${r[3]}/${r[2]}/${r[1]}`
}

// Giá trị đưa vào ô nhập tay (giống hiển thị)
function formatBirthdayInput(date, yearOnly) {
  return formatBirthday(date, yearOnly)
}

// Tuổi tính theo năm (dùng cho dòng xem trước)
function birthdayAge(date) {
  const r = (date || '').toString().match(/^(\d{4})/)
  return r ? new Date().getFullYear() - +r[1] : null
}

export default {
  dateToString,
  checkPermission,
  vld,
  is,
  fmc,
  convertDateToString,
  isGreaterThan,
  getDateMonth,
  levelOptionsParent,
  statusOptionsCare,
  parseManualBirthday,
  formatBirthday,
  formatBirthdayInput,
  birthdayAge
}