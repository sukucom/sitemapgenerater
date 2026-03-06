document.addEventListener('DOMContentLoaded', () => {
    // UI Elements
    const form = document.getElementById('crawlerForm');
    const startUrlInput = document.getElementById('startUrl');
    const maxPagesInput = document.getElementById('maxPages');
    const maxDepthInput = document.getElementById('maxDepth');
    
    const maxPagesVal = document.getElementById('maxPagesVal');
    const maxDepthVal = document.getElementById('maxDepthVal');
    
    const btnStart = document.getElementById('btnStart');
    const btnStop = document.getElementById('btnStop');
    const btnGenerateSitemap = document.getElementById('btnGenerateSitemap');
    const btnExportCsv = document.getElementById('btnExportCsv');
    const actionBar = document.getElementById('actionBar');
    
    const statusEmpty = document.getElementById('statusEmpty');
    const statusActive = document.getElementById('statusActive');
    const liveIndicator = document.getElementById('liveIndicator');
    
    // Stats
    const statQueue = document.getElementById('statQueue');
    const statCrawled = document.getElementById('statCrawled');
    const statDiscovered = document.getElementById('statDiscovered');
    const progressBar = document.getElementById('progressBar');
    const progressPercentage = document.getElementById('progressPercentage');
    const currentUrlText = document.getElementById('currentUrlText');
    const crawlingIcon = document.getElementById('crawlingIcon');
    
    // Table Elements
    const resultsTableBody = document.querySelector('#resultsTable tbody');
    const tableEmptyState = document.getElementById('tableEmptyState');
    const tableCountBadge = document.getElementById('tableCountBadge');
    
    // State
    let isCrawling = false;
    let shouldStop = false;
    
    // Update labels on range changes
    maxPagesInput.addEventListener('input', (e) => {
        maxPagesVal.textContent = e.target.value;
    });
    
    maxDepthInput.addEventListener('input', (e) => {
        maxDepthVal.textContent = e.target.value;
    });
    
    // Form submission
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        startCrawlingProcess();
    });
    
    btnStop.addEventListener('click', () => {
        shouldStop = true;
        btnStop.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> Stopping...';
        btnStop.disabled = true;
    });

    btnGenerateSitemap.addEventListener('click', generateSitemap);
    btnExportCsv.addEventListener('click', exportCsv);
    
    function resetUI() {
        statusEmpty.classList.add('d-none');
        statusActive.classList.remove('d-none');
        liveIndicator.classList.remove('d-none');
        
        btnStart.classList.add('d-none');
        btnStop.classList.remove('d-none');
        btnStop.innerHTML = '<i class="fa-solid fa-circle-stop me-2"></i> Stop Process';
        btnStop.disabled = false;
        
        actionBar.classList.add('d-none');
        
        if (tableEmptyState) {
            tableEmptyState.style.display = 'none';
        }
        
        resultsTableBody.innerHTML = '';
        
        statQueue.textContent = '0';
        statCrawled.textContent = '0';
        statDiscovered.textContent = '0';
        
        updateProgress(0);
        crawlingIcon.classList.add('fa-spin');
        crawlingIcon.classList.replace('fa-check', 'fa-spinner');
        crawlingIcon.classList.replace('text-success', 'text-primary');
    }
    
    async function startCrawlingProcess() {
        const url = startUrlInput.value;
        if (!url) return;
        
        isCrawling = true;
        shouldStop = false;
        resetUI();
        
        try {
            // First, initialize the crawl state on the backend
            currentUrlText.textContent = "Initializing queue...";
            
            const response = await fetch('crawler.php?action=init', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    url: url,
                    maxPages: maxPagesInput.value,
                    maxDepth: maxDepthInput.value
                })
            });
            
            const result = await response.json();
            
            if (result.success) {
                // Begin polling/chunking
                await processQueueChunk();
            } else {
                handleError(result.error || "Failed to initialize crawler");
            }
            
        } catch (error) {
            handleError(error.message);
        }
    }
    
    async function processQueueChunk() {
        if (shouldStop) {
            finishCrawl('Stopped by user');
            return;
        }
        
        try {
            const response = await fetch('crawler.php?action=process_chunk', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
            });
            
            const result = await response.json();
            
            if (!result.success) {
                handleError(result.error);
                return;
            }
            
            updateStats(result.stats);
            appendResultsToTable(result.newLinks);
            
            if (result.isFinished) {
                finishCrawl('Crawl completed');
            } else {
                // Continue to next chunk
                currentUrlText.textContent = result.stats.currentUrl || 'Processing links...';
                
                // Estimate progress based on discovered links vs max pages or queue drain rate
                const max = parseInt(maxPagesInput.value);
                let progress = Math.min((result.stats.crawled / Math.min(result.stats.discovered, max)) * 100, 100);
                if(isNaN(progress)) progress = 0;
                if(result.stats.queueSize === 0 && result.stats.crawled > 0) progress = 100;
                
                updateProgress(Math.round(progress));
                
                // Small delay to prevent blowing up the browser and server simultaneously
                setTimeout(processQueueChunk, 300);
            }
            
        } catch (error) {
            handleError(error.message);
        }
    }
    
    function appendResultsToTable(links) {
        if (!links || links.length === 0) return;
        
        const fragment = document.createDocumentFragment();
        
        links.forEach(link => {
            const tr = document.createElement('tr');
            
            // Generate Priority and ChangeFreq logic for UI display only (backend will properly calculate them for XML)
            let priority, changeFreq;
            if (link.depth === 0) {
                priority = '1.0'; changeFreq = 'Daily';
            } else if (link.depth === 1) {
                priority = '0.8'; changeFreq = 'Weekly';
            } else {
                priority = '0.6'; changeFreq = 'Monthly';
            }
            
            tr.innerHTML = `
                <td class="ps-4">
                    <a href="${link.url}" target="_blank" class="text-decoration-none url-text" title="${link.url}">
                        ${link.url}
                    </a>
                </td>
                <td><span class="badge bg-light text-dark border">Level ${link.depth}</span></td>
                <td><span class="text-muted">${priority}</span></td>
                <td><span class="text-muted">${changeFreq}</span></td>
            `;
            fragment.appendChild(tr);
        });
        
        resultsTableBody.appendChild(fragment);
    }
    
    function updateStats(stats) {
        if(stats.queueSize !== undefined) statQueue.textContent = stats.queueSize;
        if(stats.crawled !== undefined) statCrawled.textContent = stats.crawled;
        if(stats.discovered !== undefined) {
            statDiscovered.textContent = stats.discovered;
            tableCountBadge.textContent = `${stats.discovered} URLs`;
        }
    }
    
    function updateProgress(percent) {
        progressBar.style.width = `${percent}%`;
        progressPercentage.textContent = `${percent}%`;
    }
    
    function finishCrawl(message) {
        isCrawling = false;
        btnStart.classList.remove('d-none');
        btnStop.classList.add('d-none');
        liveIndicator.classList.add('d-none');
        
        crawlingIcon.classList.remove('fa-spin');
        crawlingIcon.classList.replace('fa-spinner', 'fa-check');
        crawlingIcon.classList.replace('text-primary', 'text-success');
        
        currentUrlText.textContent = message;
        currentUrlText.classList.remove('text-muted');
        currentUrlText.classList.add('text-success', 'fw-bold');
        
        updateProgress(100);
        
        // Show action bar if we have crawled pages
        const crawled = parseInt(statCrawled.textContent);
        if (crawled > 0) {
            actionBar.classList.remove('d-none');
        }
    }
    
    function handleError(msg) {
        isCrawling = false;
        btnStart.classList.remove('d-none');
        btnStop.classList.add('d-none');
        liveIndicator.classList.add('d-none');
        
        crawlingIcon.classList.remove('fa-spin');
        crawlingIcon.classList.replace('fa-spinner', 'fa-triangle-exclamation');
        crawlingIcon.classList.replace('text-primary', 'text-danger');
        
        currentUrlText.textContent = `Error: ${msg}`;
        currentUrlText.classList.remove('text-muted', 'text-success');
        currentUrlText.classList.add('text-danger', 'fw-bold');
    }

    async function generateSitemap() {
        const btn = btnGenerateSitemap;
        const originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> Generating...';
        btn.disabled = true;

        try {
            window.location.href = 'sitemap-generator.php?action=generate_xml';
        } catch (error) {
            alert('Failed to generate sitemap: ' + error.message);
        } finally {
            setTimeout(() => {
                btn.innerHTML = originalHtml;
                btn.disabled = false;
            }, 1000); // UI feedback
        }
    }

    async function exportCsv() {
        const btn = btnExportCsv;
        const originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> Exporting...';
        btn.disabled = true;

        try {
            window.location.href = 'sitemap-generator.php?action=generate_csv';
        } catch (error) {
            alert('Failed to export CSV: ' + error.message);
        } finally {
            setTimeout(() => {
                btn.innerHTML = originalHtml;
                btn.disabled = false;
            }, 1000); // UI feedback
        }
    }
});
