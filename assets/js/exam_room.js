// 1. Đồng hồ đếm ngược, hết giờ tự động nộp bài
var dongHo = document.getElementById('dong-ho');
var formNopBai = document.getElementById('form-nop-bai');

if (dongHo) {
  var giayConLai = parseInt(dongHo.getAttribute('data-giay'), 10) || 0;

  function hienDongHo() {
    var gio = Math.floor(giayConLai / 3600);
    var phut = Math.floor((giayConLai % 3600) / 60);
    var giay = giayConLai % 60;

    dongHo.textContent =
      String(gio).padStart(2, '0') + ':' +
      String(phut).padStart(2, '0') + ':' +
      String(giay).padStart(2, '0');

    if (giayConLai <= 300) {
      dongHo.classList.add('sap-het');
    }
  }

  hienDongHo();
  var timer = setInterval(function () {
    giayConLai--;
    if (giayConLai <= 0) {
      giayConLai = 0;
      hienDongHo();
      clearInterval(timer);
      if (formNopBai) {
        formNopBai.submit();
      }
      return;
    }
    hienDongHo();
  }, 1000);
}

// 2. Giới hạn tối đa 2 lượt nghe cho phần Nghe
var btnPhatNghe = document.getElementById('btn-phat-nghe');
var audioNghe = document.getElementById('audio-nghe');
var trangThaiNghe = document.getElementById('trang-thai-nghe');

if (btnPhatNghe && audioNghe && trangThaiNghe) {
  var khoaLuu = btnPhatNghe.getAttribute('data-key') || 'luot_nghe';
  var soLuot = parseInt(localStorage.getItem(khoaLuu) || '0', 10);

  function capNhatLuotNghe() {
    if (soLuot >= 2) {
      trangThaiNghe.textContent = 'Lượt nghe: 2/2 (Đã hết lượt)';
      btnPhatNghe.disabled = true;
    } else {
      trangThaiNghe.textContent = 'Lượt nghe: ' + soLuot + '/2';
      btnPhatNghe.disabled = false;
    }
  }

  capNhatLuotNghe();

  btnPhatNghe.onclick = function () {
    if (soLuot >= 2) return;
    audioNghe.currentTime = 0;
    audioNghe.play();
    soLuot++;
    localStorage.setItem(khoaLuu, String(soLuot));
    btnPhatNghe.disabled = true;
    trangThaiNghe.textContent = 'Đang phát (lượt ' + soLuot + '/2)...';
  };

  audioNghe.onended = function () {
    capNhatLuotNghe();
  };
}

// 3. Đếm số từ phần Viết
var oViet = document.getElementById('o-viet');
var demTu = document.getElementById('dem-tu');

if (oViet && demTu) {
  var soTuToiThieu = parseInt(oViet.getAttribute('data-min') || '0', 10);

  function capNhatSoTu() {
    var text = oViet.value.trim();
    var soTu = text === '' ? 0 : text.split(/\s+/).length;
    if (soTuToiThieu > 0) {
      demTu.textContent = 'Số từ hiện tại: ' + soTu + ' / ' + soTuToiThieu + ' từ tối thiểu';
    } else {
      demTu.textContent = 'Số từ hiện tại: ' + soTu + ' từ';
    }
  }

  oViet.oninput = capNhatSoTu;
  capNhatSoTu();
}

// 4. Ghi âm trực tiếp bằng micro cho phần Nói
var btnGhiAm = document.getElementById('btn-ghi-am');
var btnDung = document.getElementById('btn-dung');
var trangThaiGhi = document.getElementById('trang-thai-ghi');
var ngheLai = document.getElementById('nghe-lai');
var fileNoi = document.getElementById('file-noi');

if (btnGhiAm && btnDung && trangThaiGhi) {
  var mediaRecorder = null;
  var streamMicro = null;
  var doanAmThanh = [];

  btnGhiAm.onclick = async function () {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      trangThaiGhi.textContent = 'Trình duyệt không hỗ trợ ghi âm hoặc chưa chạy HTTPS/localhost. Hãy chọn file dự phòng bên dưới.';
      return;
    }

    try {
      // Xin quyền sử dụng micro
      streamMicro = await navigator.mediaDevices.getUserMedia({ audio: true });
      doanAmThanh = [];
      mediaRecorder = new MediaRecorder(streamMicro);

      mediaRecorder.ondataavailable = function (e) {
        if (e.data.size > 0) {
          doanAmThanh.push(e.data);
        }
      };

      mediaRecorder.onstop = function () {
        // Tắt micro sau khi dừng
        streamMicro.getTracks().forEach(function (t) { t.stop(); });

        var blob = new Blob(doanAmThanh, { type: 'audio/webm' });
        ngheLai.src = URL.createObjectURL(blob);
        ngheLai.style.display = 'block';

        // Gắn file vừa ghi âm vào ô input file để gửi lên PHP
        var dt = new DataTransfer();
        dt.items.add(new File([blob], 'ghi_am.webm', { type: 'audio/webm' }));
        fileNoi.files = dt.files;

        trangThaiGhi.textContent = 'Đã ghi âm xong. Bạn có thể nghe lại rồi bấm "Lưu bài Nói".';
        btnGhiAm.disabled = false;
        btnDung.disabled = true;
      };

      mediaRecorder.start();
      btnGhiAm.disabled = true;
      btnDung.disabled = false;
      trangThaiGhi.textContent = 'Đang ghi âm...';
    } catch (err) {
      trangThaiGhi.textContent = 'Không mở được micro (chưa cấp quyền hoặc không có micro). Hãy chọn file dự phòng bên dưới.';
    }
  };

  btnDung.onclick = function () {
    if (mediaRecorder && mediaRecorder.state === 'recording') {
      mediaRecorder.stop();
    }
  };
}
