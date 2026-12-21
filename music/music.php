<?php
$music_open = isset($conf['music_open']) ? intval($conf['music_open']) : 0;
$music_url = isset($conf['musicurl']) ? trim($conf['musicurl']) : '';
$music_volume = isset($conf['music_volume']) ? intval($conf['music_volume']) : 80;
$music_autoplay = isset($conf['music_autoplay']) ? intval($conf['music_autoplay']) : 1;
$music_loop = isset($conf['music_loop']) ? intval($conf['music_loop']) : 1;

if ($music_open == 1) {
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
.music-player {
  position: fixed;
  bottom: 20px;
  left: 20px;
  width: 60px;
  height: 60px;
  background: #2c3e50;
  border-radius: 50%;
  box-shadow: 0 4px 12px rgba(0,0,0,0.15);
  overflow: hidden;
  transition: all 0.3s ease;
  z-index: 9999;
  cursor: pointer;
}

.music-player.expanded {
  width: 280px;
  height: 80px;
  border-radius: 12px;
}

.music-icon {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  color: #fff;
  font-size: 24px;
  transition: all 0.3s ease;
}

.music-player.playing .music-icon i {
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0% { transform: scale(1); opacity: 1; }
  50% { transform: scale(1.08); opacity: 0.9; }
  100% { transform: scale(1); opacity: 1; }
}

.music-player.expanded .music-icon {
  opacity: 0;
  pointer-events: none;
}

.music-controls {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  gap: 15px;
  padding: 0 20px;
  opacity: 0;
  pointer-events: none;
  transition: opacity 0.3s ease;
}

.music-player.expanded .music-controls {
  opacity: 1;
  pointer-events: all;
}

.music-btn {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: #34495e;
  border: none;
  color: #fff;
  font-size: 16px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.2s ease;
}

.music-btn:hover {
  background: #4a69bd;
  transform: scale(1.05);
}

.volume-control {
  flex: 1;
  display: flex;
  align-items: center;
  gap: 8px;
}

.volume-icon {
  color: #fff;
  font-size: 14px;
}

.volume-slider {
  width: 100%;
  height: 4px;
  -webkit-appearance: none;
  background: #555;
  border-radius: 2px;
  outline: none;
}

.volume-slider::-webkit-slider-thumb {
  -webkit-appearance: none;
  width: 14px;
  height: 14px;
  border-radius: 50%;
  background: #fff;
  cursor: pointer;
  transition: all 0.2s ease;
}

.volume-slider::-webkit-slider-thumb:hover {
  background: #3498db;
  transform: scale(1.2);
}

.play-status {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #2ecc71;
  margin-left: auto;
  opacity: 0;
  transition: opacity 0.3s ease;
}

.music-player.playing .play-status {
  opacity: 1;
  animation: pulse-dot 2s infinite;
}

@keyframes pulse-dot {
  0% { transform: scale(1); opacity: 1; }
  50% { transform: scale(1.3); opacity: 0.8; }
  100% { transform: scale(1); opacity: 1; }
}
</style>

<div class="music-player" id="musicPlayer">
  <div class="music-icon">
    <i class="fas fa-play"></i>
  </div>
  
  <div class="music-controls">
    <button class="music-btn" id="playPauseBtn">
      <i class="fas fa-play"></i>
    </button>
    
    <div class="volume-control">
      <span class="volume-icon">
        <i class="fas fa-volume-up"></i>
      </span>
      <input type="range" min="0" max="1" step="0.05" value="<?php echo $music_volume / 100; ?>" class="volume-slider" id="volumeSlider">
    </div>
    
    <div class="play-status"></div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const musicPlayer = document.getElementById('musicPlayer');
  const playPauseBtn = document.getElementById('playPauseBtn');
  const volumeSlider = document.getElementById('volumeSlider');
  const musicIcon = document.querySelector('.music-icon i');
  
  const musicUrl = '<?php echo addslashes($music_url); ?>';
  const autoPlay = <?php echo $music_autoplay; ?>;
  const initVolume = <?php echo $music_volume / 100; ?>;
  const loopPlay = <?php echo $music_loop; ?>; 
  
  let audio = null;
  let isInited = false;
  let isPlaying = false;
  let autoRetractTimer = null;
  const RETRACT_DELAY = 3000;
  
  function initAudio() {
    if (isInited) return;
    
    if (!musicUrl) {
      alert('未设置音乐地址，请在配置页面填写');
      return;
    }
    
    audio = new Audio(musicUrl);
    audio.loop = loopPlay === 1;
    audio.volume = initVolume;
    
    audio.addEventListener('error', () => {
      alert('音乐加载失败，请检查地址是否有效');
      musicPlayer.classList.remove('playing', 'expanded');
      updateIcons();
    });
    
    audio.addEventListener('canplaythrough', () => {
      if (autoPlay === 1 && !isPlaying) {
        playAudio();
      }
    });
    
    isInited = true;
  }
  
  function playAudio() {
    if (!audio) return;
    
    audio.play().then(() => {
      isPlaying = true;
      musicPlayer.classList.add('playing');
      updateIcons();
      resetAutoRetract();
    }).catch(err => {
      console.log('播放失败:', err);
      if (autoPlay === 1) {
        alert('浏览器限制自动播放，请手动点击播放按钮');
      }
    });
  }
  
  function pauseAudio() {
    if (!audio || !isPlaying) return;
    
    audio.pause();
    isPlaying = false;
    musicPlayer.classList.remove('playing');
    updateIcons();
    resetAutoRetract();
  }
  
  function updateIcons() {
    playPauseBtn.innerHTML = isPlaying ? 
      '<i class="fas fa-pause"></i>' : 
      '<i class="fas fa-play"></i>';
    musicIcon.className = isPlaying ? 
      'fas fa-pause' : 
      'fas fa-play';
  }
  
  function togglePlayPause() {
    if (!isInited) {
      initAudio();
    } else {
      isPlaying ? pauseAudio() : playAudio();
    }
    
    musicPlayer.classList.remove('expanded');
    clearTimeout(autoRetractTimer);
  }
  
  function adjustVolume() {
    if (!audio) return;
    audio.volume = parseFloat(volumeSlider.value);
    
    const volumeIcon = document.querySelector('.volume-icon i');
    if (volumeSlider.value == 0) {
      volumeIcon.className = 'fas fa-volume-mute';
    } else if (volumeSlider.value < 0.5) {
      volumeIcon.className = 'fas fa-volume-down';
    } else {
      volumeIcon.className = 'fas fa-volume-up';
    }
    
    resetAutoRetract();
  }
  
  function resetAutoRetract() {
    if (musicPlayer.classList.contains('expanded')) {
      clearTimeout(autoRetractTimer);
      autoRetractTimer = setTimeout(() => {
        musicPlayer.classList.remove('expanded');
      }, RETRACT_DELAY);
    }
  }
  
  musicPlayer.addEventListener('click', (e) => {
    if (!e.target.closest('.music-controls')) {
      musicPlayer.classList.toggle('expanded');
      if (musicPlayer.classList.contains('expanded')) {
        resetAutoRetract();
      } else {
        clearTimeout(autoRetractTimer);
      }
      updateIcons();
    }
  });
  
  playPauseBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    togglePlayPause();
  });
  
  volumeSlider.addEventListener('input', adjustVolume);
  
  document.querySelector('.music-controls').addEventListener('mousemove', resetAutoRetract);
  
  function handleFirstInteraction() {
    if (!isInited) {
      initAudio();
      musicPlayer.classList.add('expanded');
      resetAutoRetract();
    } else if (!isPlaying && autoPlay === 1) {
      playAudio();
    }
    document.removeEventListener('click', handleFirstInteraction);
  }
  
  document.addEventListener('click', handleFirstInteraction);
});
</script>
<?php
}
?>