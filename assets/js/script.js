function updateChartTheme(theme) {
  if (!window.Chart) return;
  var color = theme === 'dark' ? '#d5deed' : '#666';
  var gridColor = theme === 'dark' ? '#344258' : '#edf0f5';
  Object.keys(Chart.instances).forEach(function (id) {
    var chart = Chart.instances[id];
    chart.options.color = color;
    Object.keys(chart.options.scales || {}).forEach(function (scaleName) {
      var scale = chart.options.scales[scaleName];
      scale.ticks.color = color;
      scale.grid.color = gridColor;
      scale.border.color = gridColor;
    });
    if (chart.options.plugins.legend) chart.options.plugins.legend.labels.color = color;
    chart.update();
  });
}

window.addEventListener('votingku-theme-change', function (event) {
  updateChartTheme(event.detail.theme);
});

document.addEventListener('DOMContentLoaded', function () {
  updateChartTheme(document.documentElement.getAttribute('data-theme') || 'light');
  var menuButton = document.querySelector('.menu-toggle');
  var sidebar = document.querySelector('.sidebar');
  if (menuButton && sidebar) {
    menuButton.addEventListener('click', function () { sidebar.classList.toggle('open'); });
  }

  document.querySelectorAll('[data-table-search]').forEach(function (input) {
    input.addEventListener('input', function () {
      var table = document.querySelector(input.getAttribute('data-table-search'));
      if (!table) return;
      var query = input.value.toLowerCase();
      table.querySelectorAll('tbody tr').forEach(function (row) {
        row.hidden = !row.textContent.toLowerCase().includes(query);
      });
    });
  });

  var rfidInput = document.getElementById('rfid-input');
  if (rfidInput) {
    rfidInput.focus();
    rfidInput.addEventListener('input', function () { rfidInput.value = rfidInput.value.toUpperCase(); });
  }

  var tokenButton = document.getElementById('generate-voter-token');
  var tokenInput = document.getElementById('voter-token');
  if (tokenButton && tokenInput) {
    tokenButton.addEventListener('click', function () {
      var alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
      var bytes = new Uint8Array(4);
      if (window.crypto && window.crypto.getRandomValues) {
        window.crypto.getRandomValues(bytes);
        tokenInput.value = 'EV' + String((bytes[0] * 256 + bytes[1]) % 1000).padStart(3, '0') + alphabet[bytes[2] % alphabet.length];
      } else {
        tokenInput.value = 'EV' + String(Math.floor(Math.random() * 1000)).padStart(3, '0') + alphabet[Math.floor(Math.random() * alphabet.length)];
      }
      tokenInput.dispatchEvent(new Event('input', { bubbles: true }));
    });
  }

  document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
    button.addEventListener('click', function () {
      var input = document.getElementById(button.getAttribute('data-password-toggle'));
      if (!input) return;
      var showing = input.type === 'password';
      input.type = showing ? 'text' : 'password';
      button.setAttribute('aria-pressed', showing ? 'true' : 'false');
      button.setAttribute('aria-label', showing ? 'Sembunyikan password' : 'Tampilkan password');
      button.innerHTML = showing ? '<i class="fa-regular fa-eye-slash"></i>' : '<i class="fa-regular fa-eye"></i>';
    });
  });

  document.querySelectorAll('[data-confirm-message]').forEach(function (button) {
    button.addEventListener('click', function (event) {
      if (!window.confirm(button.getAttribute('data-confirm-message'))) event.preventDefault();
    });
  });

  var voteModal = document.getElementById('vote-modal');
  if (voteModal) {
    document.querySelectorAll('[data-vote-candidate]').forEach(function (button) {
      button.addEventListener('click', function () {
        voteModal.querySelector('[name="candidate_id"]').value = button.getAttribute('data-vote-candidate');
        voteModal.querySelector('[data-candidate-name]').textContent = button.getAttribute('data-candidate-name');
        voteModal.classList.add('open');
      });
    });
    voteModal.querySelectorAll('[data-modal-close]').forEach(function (button) {
      button.addEventListener('click', function () { voteModal.classList.remove('open'); });
    });
  }

  var resultsRoot = document.getElementById('public-results');
  if (resultsRoot) {
    var resultsContent = document.getElementById('results-content');
    var resultsLock = document.getElementById('results-locked');
    var resultsState = document.getElementById('results-live-state');
    var resultsList = document.getElementById('public-results-list');
    var chartCanvas = document.getElementById('public-results-chart');
    var initial = window.eVotingPublicResults || { available: false, labels: [], values: [] };
    var chart = null;
    var showCandidatePhotos = document.body.classList.contains('welcome-page');

    function renderPublicResults(data) {
      if (!data.available) {
        resultsContent.hidden = true;
        resultsLock.hidden = false;
        resultsState.classList.remove('is-live');
        resultsState.innerHTML = '<i class="fa-solid fa-lock"></i> Hasil menunggu penutupan';
        return;
      }

      resultsContent.hidden = false;
      resultsLock.hidden = true;
      resultsState.classList.add('is-live');
      resultsState.innerHTML = '<span class="live-dot"></span> Memperbarui otomatis';

      var rows = data.results || [];
      var totalVotes = Number(data.total_votes) || 0;
      resultsList.replaceChildren();
      rows.forEach(function (candidate) {
        var row = document.createElement('div');
        row.className = 'public-result-row';
        var photo = null;
        if (showCandidatePhotos) {
          var photoPath = (window.votingkuCandidatePhotos || {})[String(candidate.nomor_urut)] || '';
          if (/^uploads\/kandidat\/[a-z0-9._-]+\.(?:jpg|jpeg|png|webp)$/i.test(photoPath)) {
            photo = document.createElement('img');
            photo.className = 'public-result-photo';
            photo.src = photoPath;
            photo.alt = 'Foto ' + candidate.nama;
            photo.loading = 'lazy';
          } else {
            photo = document.createElement('span');
            photo.className = 'public-result-placeholder';
            photo.innerHTML = '<i class="fa-regular fa-user" aria-hidden="true"></i>';
            photo.setAttribute('aria-label', 'Foto kandidat tidak tersedia');
          }
        }
        var number = document.createElement('span');
        number.className = 'public-result-number';
        number.textContent = candidate.nomor_urut;
        var name = document.createElement('span');
        name.className = 'public-result-name';
        name.appendChild(document.createTextNode(candidate.nama));
        var className = document.createElement('small');
        className.textContent = candidate.kelas;
        name.appendChild(className);
        var votes = document.createElement('span');
        votes.className = 'public-result-votes';
        votes.appendChild(document.createTextNode(candidate.jumlah_suara));
        var percentage = document.createElement('small');
        percentage.textContent = candidate.persentase + '%';
        votes.appendChild(percentage);
        var progress = document.createElement('span');
        progress.className = 'public-result-progress';
        var progressBar = document.createElement('span');
        progressBar.style.width = candidate.persentase + '%';
        progress.appendChild(progressBar);
        if (photo) row.append(photo);
        row.append(number, name, votes, progress);
        resultsList.appendChild(row);
      });

      var total = document.createElement('div');
      total.className = 'public-result-total';
      total.appendChild(document.createTextNode('Total suara masuk: '));
      var totalValue = document.createElement('b');
      totalValue.textContent = totalVotes;
      total.appendChild(totalValue);
      resultsList.appendChild(total);

      var winner = document.createElement('div');
      winner.className = 'public-results-winner' + (data.is_tie ? ' is-tie' : '');
      if (totalVotes === 0) {
        winner.textContent = 'Belum ada suara yang masuk.';
      } else if (data.is_tie) {
        winner.textContent = 'Hasil seri: ' + (data.leaders || []).join(', ') + ' memperoleh suara terbanyak.';
      } else {
        winner.textContent = 'Perolehan suara terbanyak: ' + ((data.leaders || [])[0] || '') + '.';
      }
      resultsList.appendChild(winner);

      if (window.Chart && chartCanvas) {
        var labels = rows.map(function (candidate) { return candidate.nomor_urut + '. ' + candidate.nama; });
        var values = rows.map(function (candidate) { return Number(candidate.jumlah_suara); });
        if (!chart) {
          chart = new Chart(chartCanvas, {
            type: 'bar',
            data: { labels: labels, datasets: [{ label: 'Jumlah suara', data: values, backgroundColor: '#3563e9', borderRadius: 7, maxBarThickness: 45 }] },
            options: {
              responsive: true,
              maintainAspectRatio: false,
              scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#edf0f5' } }, x: { grid: { display: false } } },
              plugins: { legend: { display: false } }
            }
          });
          updateChartTheme(document.documentElement.getAttribute('data-theme') || 'light');
        } else {
          chart.data.labels = labels;
          chart.data.datasets[0].data = values;
          chart.update();
        }
      }
    }

    if (initial.available) renderPublicResults(initial);

    function refreshPublicResults() {
      fetch('api/live_results.php', { cache: 'no-store', headers: { Accept: 'application/json' } })
        .then(function (response) {
          if (!response.ok) throw new Error('Unable to refresh public results');
          return response.json();
        })
        .then(renderPublicResults)
        .catch(function () {
          resultsState.title = 'Pembaruan tertunda. Data akan dicoba kembali.';
        });
    }

    refreshPublicResults();
    window.setInterval(refreshPublicResults, showCandidatePhotos ? 5000 : 10000);
  }
});
