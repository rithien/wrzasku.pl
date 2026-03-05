document.addEventListener('DOMContentLoaded', () => {
    // Fetch and display PoE Ladder (executed only if ladder-tbody exists)
    const ladderTbody = document.getElementById('ladder-tbody');
    const prevBtn = document.getElementById('ladder-prev');
    const nextBtn = document.getElementById('ladder-next');
    const infoSpan = document.getElementById('ladder-info');
    
    if (ladderTbody) {
        let currentOffset = 0;
        const limit = 10;
        let totalEntries = 0;

        const loadLadder = (offset) => {
            // Pokaż wskaźnik ładowania
            ladderTbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding: 2rem;">Ładowanie rankingu... <i class="fa-solid fa-spinner fa-spin"></i></td></tr>';
            
            if (prevBtn) prevBtn.disabled = true;
            if (nextBtn) nextBtn.disabled = true;

            const ladderUrl = `ladder_proxy.php?limit=${limit}&offset=${offset}`;
            
            fetch(ladderUrl)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (!data.entries || data.entries.length === 0) {
                        ladderTbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding: 2rem;">Brak danych do wyświetlenia. Liga jeszcze nie wystartowała lub nikt nie zdobył poziomu.</td></tr>';
                        return;
                    }
                    
                    totalEntries = data.total || 0;
                    ladderTbody.innerHTML = ''; // Clear loading text
                    
                    data.entries.forEach(entry => {
                        const row = document.createElement('tr');
                        
                        // Bezpieczne pobieranie danych
                        const rank = entry.rank || '-';
                        const charName = entry.character?.name || 'Nieznana postać';
                        const charClass = entry.character?.class || '-';
                        const charLevel = entry.character?.level || '-';
                        const isDead = entry.dead;
                        const isRetired = entry.retired;
                        const accName = entry.account?.name || '-';
                        const twitchName = entry.account?.twitch?.name;
                        
                        let accNameDisplay = accName;

                        if (entry.public && entry.account?.name && entry.character?.name) {
                            const profileUrl = `https://www.pathofexile.com/account/view-profile/${encodeURIComponent(entry.account.name)}/characters?characterName=${encodeURIComponent(entry.character.name)}`;
                            accNameDisplay = `<a href="${profileUrl}" target="_blank" class="profile-link">${accName}</a>`;
                        }

                        // Formatowanie statusu gracza
                        let statusHtml = '<span class="status-alive">Alive</span>';
                        if (isDead) {
                            statusHtml = '<span class="status-dead">Dead</span>';
                        }
                        if (isRetired) {
                            statusHtml += ' / <span class="status-retired">Retired</span>';
                        }

                        // Formatowanie Twitcha
                        let twitchHtml = '-';
                        if (twitchName) {
                            twitchHtml = `<a href="https://twitch.tv/${twitchName}" target="_blank" class="twitch-link"><i class="fa-brands fa-twitch"></i> ${twitchName}</a>`;
                        }
                        
                        row.innerHTML = `
                            <td><strong>#${rank}</strong></td>
                            <td>${charName} <span style="color: var(--poe-accent); font-size: 0.9em; opacity: 0.8;">(${charClass})</span></td>
                            <td>${charLevel}</td>
                            <td>${statusHtml}</td>
                            <td>${accNameDisplay}</td>
                            <td>${twitchHtml}</td>
                        `;
                        
                        ladderTbody.appendChild(row);
                    });

                    // Aktualizacja paginacji
                    const currentPage = Math.floor(offset / limit) + 1;
                    const totalPages = Math.ceil(totalEntries / limit);
                    
                    if (infoSpan) {
                        infoSpan.innerText = `Strona ${currentPage} z ${totalPages > 0 ? totalPages : 1}`;
                    }

                    if (prevBtn) {
                        prevBtn.disabled = offset === 0;
                    }
                    if (nextBtn) {
                        nextBtn.disabled = (offset + limit) >= totalEntries;
                    }
                })
                .catch(error => {
                    console.error('Error fetching ladder data:', error);
                    ladderTbody.innerHTML = '<tr><td colspan="6" style="text-align:center; padding: 2rem; color: #ff4c4c;">Wystąpił błąd podczas pobierania rankingu. Nie jesteśmy w stanie połączyć się z serwerami PoE.</td></tr>';
                });
        };

        if (prevBtn) {
            prevBtn.addEventListener('click', () => {
                if (currentOffset >= limit) {
                    currentOffset -= limit;
                    loadLadder(currentOffset);
                }
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                if ((currentOffset + limit) < totalEntries) {
                    currentOffset += limit;
                    loadLadder(currentOffset);
                }
            });
        }

        // Pierwsze załadowanie
        loadLadder(currentOffset);
    }
});
