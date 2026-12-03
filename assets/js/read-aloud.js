document.addEventListener('DOMContentLoaded', () => {
  const toggleButton = document.getElementById('readAloudToggle');
  const status = document.getElementById('readAloudStatus');
  const main = document.getElementById('main-content');
  const speechConfig = window.READ_ALOUD_CONFIG || {};
  const messages = window.READ_ALOUD_TEXT || {};
  if (!toggleButton || !status || !main) return;

  const AudioContextConstructor = window.AudioContext || window.webkitAudioContext;
  let audioContext = null;
  if (AudioContextConstructor) {
    try {
      audioContext = new AudioContextConstructor();
    } catch (error) {
      console.warn('Web Audio could not be initialized; using HTML audio playback.', error);
      audioContext = null;
    }
  }
  const language = document.documentElement.lang === 'ne' ? 'ne' : 'en';
  let runId = 0;
  let activeController = null;
  let activeSource = null;
  let activeAudio = null;
  let activeAudioUrl = null;
  let finishActivePlayback = null;

  const splitText = text => {
    const chunks = [];
    let remaining = text.trim();
    while (remaining.length > 1800) {
      let boundary = Math.max(
        remaining.lastIndexOf('. ', 1799),
        remaining.lastIndexOf('! ', 1799),
        remaining.lastIndexOf('? ', 1799),
        remaining.lastIndexOf('। ', 1799),
        remaining.lastIndexOf(' ', 1799)
      );
      if (boundary < 900) boundary = 1800;
      chunks.push(remaining.slice(0, boundary + 1).trim());
      remaining = remaining.slice(boundary + 1).trim();
    }
    if (remaining) chunks.push(remaining);
    return chunks;
  };

  const setIdle = message => {
    toggleButton.setAttribute('aria-pressed', 'false');
    status.textContent = message;
    toggleButton.focus();
  };

  const serviceError = message => {
    const error = new Error(message);
    error.userFacing = true;
    return error;
  };

  const finishPlayback = error => {
    if (finishActivePlayback) finishActivePlayback(error);
  };

  const playAudioElement = blob => new Promise((resolve, reject) => {
    const audio = new Audio();
    const objectUrl = URL.createObjectURL(blob);
    let settled = false;
    audio.src = objectUrl;
    activeAudio = audio;
    activeAudioUrl = objectUrl;

    const settle = error => {
      if (settled) return;
      settled = true;
      audio.removeEventListener('ended', onEnded);
      audio.removeEventListener('error', onError);
      audio.pause();
      audio.removeAttribute('src');
      audio.load();
      URL.revokeObjectURL(objectUrl);
      if (activeAudio === audio) {
        activeAudio = null;
        activeAudioUrl = null;
        finishActivePlayback = null;
      }
      if (error) reject(error);
      else resolve();
    };
    const onEnded = () => settle();
    const onError = () => settle(new Error(messages.audioError));
    finishActivePlayback = settle;
    audio.addEventListener('ended', onEnded);
    audio.addEventListener('error', onError);
    audio.play().catch(onError);
  });

  const playAudio = async blob => {
    if (!audioContext) return playAudioElement(blob);
    const audioBuffer = await audioContext.decodeAudioData(await blob.arrayBuffer());
    return new Promise((resolve, reject) => {
      const source = audioContext.createBufferSource();
      let settled = false;
      source.buffer = audioBuffer;
      source.connect(audioContext.destination);
      activeSource = source;

      const settle = error => {
        if (settled) return;
        settled = true;
        source.onended = null;
        source.disconnect();
        if (activeSource === source) {
          activeSource = null;
          finishActivePlayback = null;
        }
        if (error) reject(error);
        else resolve();
      };
      source.onended = () => settle();
      finishActivePlayback = settle;
      try {
        source.start();
      } catch (error) {
        settle(new Error(messages.audioError));
      }
    });
  };

  const stopCurrentRun = () => {
    runId++;
    if (activeController) {
      activeController.abort();
      activeController = null;
    }
    if (activeAudio) {
      activeAudio.pause();
      activeAudio.currentTime = 0;
    }
    if (activeAudioUrl) {
      URL.revokeObjectURL(activeAudioUrl);
      activeAudioUrl = null;
    }
    if (activeSource) {
      try {
        activeSource.stop();
      } catch (error) {
        if (error.name !== 'InvalidStateError') throw error;
      }
    }
    finishPlayback();
  };

  window.addEventListener('pagehide', stopCurrentRun);

  toggleButton.addEventListener('click', async () => {
    if (toggleButton.getAttribute('aria-pressed') === 'true') {
      stopCurrentRun();
      setIdle(messages.stopped);
      return;
    }
    if ((language === 'ne' && !speechConfig.nepaliConfigured)
      || (language === 'en' && !speechConfig.englishConfigured)) {
      status.textContent = messages.unconfigured;
      return;
    }
    if (!speechConfig.endpoint || !speechConfig.csrf) {
      status.textContent = messages.error;
      return;
    }

    const content = main.cloneNode(true);
    content.querySelectorAll('script, style, [hidden], [aria-hidden="true"], .read-aloud-controls').forEach(element => element.remove());
    const pageText = (content.innerText || content.textContent || '')
      .replace(/[ \t]+/g, ' ')
      .replace(/\n{2,}/g, '. ')
      .replace(/\n/g, ', ')
      .trim();
    if (!pageText) {
      status.textContent = messages.empty;
      return;
    }
    if (pageText.length > 20000) {
      status.textContent = messages.pageTooLong;
      return;
    }

    const chunks = splitText(pageText);
    const currentRun = ++runId;
    toggleButton.setAttribute('aria-pressed', 'true');
    status.textContent = messages.reading;

    try {
      if (audioContext && audioContext.state === 'suspended') await audioContext.resume();
      for (const chunk of chunks) {
        if (currentRun !== runId) return;
        const controller = new AbortController();
        activeController = controller;
        const response = await fetch(speechConfig.endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': speechConfig.csrf
          },
          body: JSON.stringify({ text: chunk, language }),
          signal: controller.signal
        });
        if (currentRun !== runId) return;
        if (!response.ok) {
          const result = await response.json().catch(() => ({}));
          activeController = null;
          throw serviceError(result.error || messages.error);
        }
        if (!(response.headers.get('Content-Type') || '').toLowerCase().startsWith('audio/')) {
          activeController = null;
          throw new Error(messages.error);
        }
        const audio = await response.blob();
        activeController = null;
        if (currentRun !== runId) return;
        if (!audio.size) throw new Error(messages.error);
        await playAudio(audio);
      }
      if (currentRun === runId) setIdle(messages.finished);
    } catch (error) {
      if (currentRun !== runId) return;
      stopCurrentRun();
      setIdle(error && error.userFacing ? error.message : messages.error);
    }
  });
});
