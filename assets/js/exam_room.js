// JavaScript hỗ trợ Phòng thi 4 kỹ năng:
// 1. Đếm ngược thời gian và tự động nộp bài khi hết giờ
// 2. Giới hạn 2 lượt phát audio cho phần Nghe
// 3. Đếm số từ theo thời gian thực cho phần Viết
// 4. Ghi âm trực tiếp trên trình duyệt (MediaRecorder API) cho phần Nói

(function () {
  'use strict';

  // =========================================================================
  // 1. ĐỒNG HỒ ĐẾM NGƯỢC & TỰ ĐỘNG NỘP BÀI
  // =========================================================================
  const timerEl = document.getElementById('exam-timer');
  const submitForm = document.getElementById('submit-exam-form');
  const submitBtn = document.getElementById('btn-submit-exam');

  if (submitBtn && submitForm) {
    submitBtn.addEventListener('click', function (ev) {
      const ok = window.confirm(
        'Bạn chắc chắn muốn nộp bài thi? Hãy đảm bảo bạn đã bấm Lưu ở từng kỹ năng trước khi nộp.'
      );
      if (!ok) {
        ev.preventDefault();
      }
    });
  }

  if (timerEl) {
    let remaining = parseInt(timerEl.dataset.remainingSeconds || '0', 10);
    if (isNaN(remaining) || remaining < 0) {
      remaining = 0;
    }

    function formatTime(sec) {
      const h = Math.floor(sec / 3600);
      const m = Math.floor((sec % 3600) / 60);
      const s = sec % 60;
      return [h, m, s].map((n) => String(n).padStart(2, '0')).join(':');
    }

    function renderTimer() {
      timerEl.textContent = formatTime(remaining);
      if (remaining <= 300) {
        timerEl.classList.add('timer-warning');
      }
    }

    renderTimer();

    const intervalId = window.setInterval(function () {
      remaining--;
      if (remaining <= 0) {
        remaining = 0;
        renderTimer();
        window.clearInterval(intervalId);
        if (submitForm) {
          submitForm.submit();
        }
        return;
      }
      renderTimer();
    }, 1000);
  }

  // =========================================================================
  // 2. GIỚI HẠN LƯỢT NGHE AUDIO (TỐI ĐA 2 LƯỢT)
  // =========================================================================
  document.querySelectorAll('[data-audio-limiter]').forEach(function (box) {
    const audio = box.querySelector('.js-limited-audio');
    const playBtn = box.querySelector('.js-audio-play-btn');
    const counterEl = box.querySelector('.js-audio-counter');
    const maxPlays = parseInt(box.dataset.maxPlays || '2', 10);
    const storageKey = box.dataset.storageKey || 'cnweb_audio_plays';

    if (!audio || !playBtn || !counterEl) {
      return;
    }

    let playCount = parseInt(window.localStorage.getItem(storageKey) || '0', 10);
    if (isNaN(playCount) || playCount < 0) {
      playCount = 0;
    }

    function updateAudioUI() {
      if (playCount >= maxPlays) {
        counterEl.textContent = `Lượt nghe: ${maxPlays}/${maxPlays} (Đã hết lượt nghe)`;
        playBtn.disabled = true;
        playBtn.textContent = 'Đã hết lượt nghe';
      } else {
        counterEl.textContent = `Lượt nghe: ${playCount}/${maxPlays}`;
        playBtn.disabled = false;
      }
    }

    updateAudioUI();

    playBtn.addEventListener('click', function () {
      if (playCount >= maxPlays) {
        return;
      }
      if (!audio.paused) {
        return;
      }
      audio.currentTime = 0;
      audio.play().then(function () {
        playCount++;
        window.localStorage.setItem(storageKey, String(playCount));
        playBtn.disabled = true;
        playBtn.textContent = 'Đang phát...';
        counterEl.textContent = `Lượt nghe: ${playCount}/${maxPlays}`;
      }).catch(function () {
        counterEl.textContent = 'Không thể phát file audio. Kiểm tra file hoặc quyền âm thanh.';
      });
    });

    audio.addEventListener('ended', function () {
      playBtn.textContent = 'Phát bài nghe';
      updateAudioUI();
    });
  });

  // =========================================================================
  // 3. ĐẾM SỐ TỪ THEO THỜI GIAN THỰC (PHẦN VIẾT)
  // =========================================================================
  function countWords(text) {
    const trimmed = text.trim();
    if (trimmed === '') {
      return 0;
    }
    return trimmed.split(/\s+/).length;
  }

  document.querySelectorAll('.js-writing-textarea').forEach(function (textarea) {
    const targetId = textarea.dataset.counterTarget;
    const minWords = parseInt(textarea.dataset.minWords || '0', 10);
    const counterEl = targetId ? document.getElementById(targetId) : null;

    if (!counterEl) {
      return;
    }

    function updateWordCount() {
      const words = countWords(textarea.value);
      if (minWords > 0) {
        counterEl.textContent = `Số từ hiện tại: ${words} / ${minWords} từ tối thiểu`;
        counterEl.classList.toggle('ok', words >= minWords);
        counterEl.classList.toggle('short', words < minWords);
      } else {
        counterEl.textContent = `Số từ hiện tại: ${words} từ`;
        counterEl.classList.add('ok');
      }
    }

    textarea.addEventListener('input', updateWordCount);
    updateWordCount();
  });

  // =========================================================================
  // 4. GHI ÂM TRỰC TIẾP BẰNG MEDIARECORDER API (PHẦN NÓI)
  // =========================================================================
  document.querySelectorAll('.js-speaking-form').forEach(function (form) {
    const recorderBox = form.querySelector('[data-recorder]');
    if (!recorderBox) {
      return;
    }

    const btnRecord = recorderBox.querySelector('.js-btn-record');
    const btnStop = recorderBox.querySelector('.js-btn-stop');
    const statusEl = recorderBox.querySelector('.js-recorder-status');
    const previewAudio = recorderBox.querySelector('.js-recorder-preview');
    const fileInput = form.querySelector('.js-speaking-file');

    if (!btnRecord || !btnStop || !statusEl || !previewAudio || !fileInput) {
      return;
    }

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || typeof MediaRecorder === 'undefined') {
      btnRecord.disabled = true;
      statusEl.textContent =
        'Trình duyệt hiện không hỗ trợ ghi âm trực tiếp (hoặc chưa chạy trên HTTPS / localhost). Hãy chọn file audio dự phòng bên dưới.';
      return;
    }

    let mediaRecorder = null;
    let mediaStream = null;
    let audioChunks = [];
    let recordSeconds = 0;
    let recordTimer = null;

    btnRecord.addEventListener('click', async function () {
      try {
        mediaStream = await navigator.mediaDevices.getUserMedia({ audio: true });
        audioChunks = [];
        mediaRecorder = new MediaRecorder(mediaStream);

        mediaRecorder.addEventListener('dataavailable', function (ev) {
          if (ev.data && ev.data.size > 0) {
            audioChunks.push(ev.data);
          }
        });

        mediaRecorder.addEventListener('stop', function () {
          if (recordTimer) {
            window.clearInterval(recordTimer);
            recordTimer = null;
          }
          if (mediaStream) {
            mediaStream.getTracks().forEach((track) => track.stop());
            mediaStream = null;
          }

          const mimeType = mediaRecorder.mimeType || 'audio/webm';
          const ext = mimeType.includes('ogg') ? 'ogg' : 'webm';
          const blob = new Blob(audioChunks, { type: mimeType });
          const audioUrl = URL.createObjectURL(blob);

          previewAudio.src = audioUrl;
          previewAudio.style.display = 'block';

          // Gắn file vừa ghi âm vào ô input file để gửi lên PHP qua Form POST
          if (typeof DataTransfer !== 'undefined') {
            const dt = new DataTransfer();
            const recordedFile = new File([blob], `speaking_record.${ext}`, { type: mimeType });
            dt.items.add(recordedFile);
            fileInput.files = dt.files;
            statusEl.textContent = `Đã ghi xong (${recordSeconds} giây). Nghe lại bên dưới rồi bấm "Lưu bài Nói".`;
          } else {
            statusEl.textContent = 'Đã ghi xong nhưng trình duyệt không hỗ trợ gắn tự động. Hãy tải file dự phòng.';
          }

          btnRecord.disabled = false;
          btnStop.disabled = true;
        });

        mediaRecorder.start();
        recordSeconds = 0;
        btnRecord.disabled = true;
        btnStop.disabled = false;
        statusEl.textContent = 'Đang ghi âm... (0 giây)';

        recordTimer = window.setInterval(function () {
          recordSeconds++;
          statusEl.textContent = `Đang ghi âm... (${recordSeconds} giây)`;
        }, 1000);
      } catch (err) {
        statusEl.textContent =
          'Không thể truy cập micro (chưa cấp quyền hoặc máy không có micro). Bạn vẫn có thể chọn file ghi âm dự phòng bên dưới.';
      }
    });

    btnStop.addEventListener('click', function () {
      if (mediaRecorder && mediaRecorder.state === 'recording') {
        mediaRecorder.stop();
      }
    });
  });
})();
