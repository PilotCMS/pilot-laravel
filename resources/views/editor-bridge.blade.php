@if(config('pilot.editor_bridge.enabled', true))
    <style>
        [data-pilot-editable="block"] {
            position: relative;
            outline: 1px solid transparent;
            outline-offset: 3px;
            cursor: pointer;
            transition: outline-color 180ms ease, box-shadow 180ms ease, background-color 180ms ease;
        }

        [data-pilot-editable="block"]:hover {
            outline-color: #2dd4bf;
            background-color: rgba(240, 253, 250, 0.45);
        }

        [data-pilot-editable="block"][data-pilot-selected="true"] {
            position: relative;
            outline: 1px solid #14b8a6;
            border-color: #00b3b0 !important;
            box-shadow: 0 0 0 3px rgba(20, 184, 166, 0.08);
        }

        [data-pilot-editable="block"]::before {
            content: attr(data-pilot-component);
            position: absolute;
            top: -28px;
            left: 0;
            z-index: 2147483646;
            display: block;
            opacity: 0;
            visibility: hidden;
            transition: opacity 180ms ease, visibility 180ms ease;
            border-radius: 6px;
            background: #0f172a;
            padding: 4px 8px;
            color: white;
            font: 700 11px/1 ui-sans-serif, system-ui, sans-serif;
            pointer-events: none;
        }

        [data-pilot-editable="block"]:hover::before,
        [data-pilot-editable="block"][data-pilot-selected="true"]::before {
            opacity: 1;
            visibility: visible;
        }

        [data-pilot-editable="block"]::after {
            content: '';
            position: absolute;
            inset: -2px;
            border: 1px solid rgba(0, 179, 176, 0.65);
            opacity: 0;
            transition: opacity 180ms ease;
            border-radius: inherit;
            pointer-events: none;
            z-index: 50;
        }

        [data-pilot-editable="block"][data-pilot-selected="true"]::after {
            opacity: 1;
        }

        .pilot-preview-toolbar {
            position: absolute;
            top: -34px;
            right: 0;
            z-index: 2147483647;
            display: flex;
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity 180ms ease, visibility 180ms ease;
            align-items: center;
            gap: 2px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background: white;
            padding: 2px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.12);
        }

        [data-pilot-editable="block"]:hover > .pilot-preview-toolbar,
        [data-pilot-editable="block"][data-pilot-selected="true"] > .pilot-preview-toolbar {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
        }

        .pilot-preview-toolbar button {
            display: flex;
            height: 26px;
            min-width: 26px;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: 6px;
            background: transparent;
            color: #475569;
            font: 700 12px/1 ui-sans-serif, system-ui, sans-serif;
            cursor: pointer;
        }

        .pilot-preview-toolbar button:hover {
            background: #f0fdfa;
            color: #0d9488;
        }
        @media (prefers-reduced-motion: reduce) {
            [data-pilot-editable="block"],
            [data-pilot-editable="block"]::before,
            [data-pilot-editable="block"]::after,
            .pilot-preview-toolbar {
                transition: none;
            }
        }
    </style>
    <script>
        (() => {
            const liveRootSelector = '{{ config('pilot.editor_bridge.live_root', '[data-pilot-live-root]') }}';
            const endpoint = @json(\Illuminate\Support\Facades\Route::has('api.preview.render') ? route('api.preview.render') : null);
            const parentOrigin = (() => {
                try {
                    return document.referrer ? new URL(document.referrer).origin : '*';
                } catch (error) {
                    return '*';
                }
            })();

            /* ─────────────────────────────────────────────────────────
             * FIELD PATCH STORYBOARD
             *
             *    0ms   matching preview fields receive saved text
             *  140ms   subtle opacity settle completes without a reload
             * ───────────────────────────────────────────────────────── */
            const FIELD_PATCH_MOTION = {
                duration: 140,
                easing: 'cubic-bezier(0.2, 0, 0, 1)',
            };

            window.PilotCms = window.PilotCms || {};
            window.PilotCms.livePreview = {
                async render(payload, options = {}) {
                    if (! endpoint) {
                        throw new Error('Pilot live preview endpoint is not available.');
                    }

                    const response = await fetch(endpoint, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        },
                        body: JSON.stringify({
                            ...payload,
                            locale: options.locale || document.documentElement.lang || '{{ app()->getLocale() }}',
                        }),
                    });

                    if (! response.ok) {
                        throw new Error(`Pilot live preview failed with ${response.status}`);
                    }

                    const result = await response.json();
                    const liveRoot = document.querySelector(options.liveRootSelector || liveRootSelector);

                    if (liveRoot && result.html) {
                        liveRoot.innerHTML = result.html;
                    }

                    return result;
                },
            };

            const shouldDisablePreviewLink = (event, link) => {
                if (! link || window.parent === window || event.defaultPrevented) {
                    return false;
                }

                if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
                    return false;
                }

                const target = link.getAttribute('target');

                return ! target || target === '_self';
            };

            const disablePreviewLinkNavigation = (event) => {
                const link = event.target.closest('a[href]');

                if (! shouldDisablePreviewLink(event, link)) {
                    return false;
                }

                event.preventDefault();

                return true;
            };

            document.addEventListener('click', disablePreviewLinkNavigation, true);

            const ensurePreviewToolbar = (editable) => {
                // Transparent layout wrappers have no box; attach editing controls to their visual root.
                if (getComputedStyle(editable).display === 'contents') {
                    const roots = Array.from(editable.children).filter(element => !element.classList.contains('pilot-preview-toolbar'));
                    const visualRoot = roots.sort((left, right) => {
                        const a = left.getBoundingClientRect();
                        const b = right.getBoundingClientRect();
                        return (b.width * b.height) - (a.width * a.height);
                    })[0];
                    if (visualRoot && !visualRoot.hasAttribute('data-pilot-editable')) {
                        Array.from(editable.attributes).filter(attribute => attribute.name.startsWith('data-pilot-')).forEach(attribute => {
                            visualRoot.setAttribute(attribute.name, attribute.value);
                            editable.removeAttribute(attribute.name);
                        });
                        editable = visualRoot;
                    }
                }

                if (editable.querySelector(':scope > .pilot-preview-toolbar')) {
                    return;
                }

                const toolbar = document.createElement('div');
                toolbar.className = 'pilot-preview-toolbar';
                toolbar.setAttribute('aria-hidden', 'true');
                toolbar.innerHTML = `
                    <button type="button" data-pilot-action="move-up" title="Move up">↑</button>
                    <button type="button" data-pilot-action="move-down" title="Move down">↓</button>
                    <button type="button" data-pilot-action="duplicate" title="Duplicate">⧉</button>
                    <button type="button" data-pilot-action="delete" title="Delete">×</button>
                `;

                editable.prepend(toolbar);
            };

            const preparePreviewToolbars = () => {
                document.querySelectorAll('[data-pilot-editable="block"]').forEach(ensurePreviewToolbar);
            };

            const syncSelectedBlock = (blockId) => {
                preparePreviewToolbars();
                document.querySelectorAll('[data-pilot-selected="true"]').forEach((element) => {
                    if (element.dataset.pilotBlockId !== String(blockId)) {
                        element.removeAttribute('data-pilot-selected');
                    }
                });

                if (! blockId) {
                    return;
                }

                document.querySelectorAll('[data-pilot-editable="block"]').forEach((element) => {
                    if (element.dataset.pilotBlockId === String(blockId)) {
                        element.setAttribute('data-pilot-selected', 'true');
                    }
                });
            };

            /* SELECTION STORYBOARD
             *   0ms   keep visible blocks anchored; reveal only clipped content
             * 180ms   outline, label and toolbar settle without a layout change
             */
            const SELECTION_MOTION = { focusInset: 48 };

            const scrollBlockIntoView = (blockId, behavior = 'smooth') => {
                if (! blockId) {
                    return false;
                }

                const block = Array.from(document.querySelectorAll('[data-pilot-editable="block"]'))
                    .find((element) => element.dataset.pilotBlockId === String(blockId));

                if (! block) {
                    return false;
                }

                const bounds = block.getBoundingClientRect();
                const inset = Math.min(SELECTION_MOTION.focusInset, window.innerHeight / 4);
                const bottom = window.innerHeight - inset;
                const visible = Math.min(bounds.bottom, bottom) - Math.max(bounds.top, inset);
                const comfortablyVisible = Math.min(bounds.height, bottom - inset);
                const oversized = bounds.height > bottom - inset;

                if ((bounds.top >= inset && bounds.bottom <= bottom)
                    || (oversized && visible >= comfortablyVisible / 2)) {
                    return true;
                }

                const delta = bounds.top < inset || oversized
                    ? bounds.top - inset
                    : bounds.bottom - bottom;
                window.scrollTo({
                    top: Math.max(0, window.scrollY + delta),
                    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : behavior,
                });

                return true;
            };

            const patchPreviewField = ({ blockId, fieldKey, value }) => {
                const fields = Array.from(document.querySelectorAll('[data-pilot-editable="field"]'))
                    .filter((element) => element.dataset.pilotBlockId === String(blockId)
                        && element.dataset.pilotField === String(fieldKey));

                fields.forEach((element) => {
                    const nextValue = value == null ? '' : String(value);

                    element.textContent = nextValue;
                    element.dataset.pilotOriginalValue = nextValue;

                    if (! window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                        element.animate?.([
                            { opacity: 0.72 },
                            { opacity: 1 },
                        ], FIELD_PATCH_MOTION);
                    }
                });

                return fields.length > 0;
            };

            preparePreviewToolbars();

            const initialSelectedBlockId = new URLSearchParams(window.location.search).get('pilot_selected_block');

            syncSelectedBlock(initialSelectedBlockId);
            scrollBlockIntoView(initialSelectedBlockId, 'instant');

            window.addEventListener('message', (event) => {
                if (parentOrigin !== '*' && event.origin !== parentOrigin) {
                    return;
                }

                if (event.data?.type === 'pilot-preview-sync-selected-block') {
                    syncSelectedBlock(event.data.blockId);
                }

                if (event.data?.type === 'pilot-preview-restore-scroll') {
                    const { x, y } = event.data.position ?? {};

                    if (Number.isFinite(x) && Number.isFinite(y)) {
                        window.scrollTo({ left: x, top: y, behavior: 'instant' });
                    }
                }

                if (event.data?.type === 'pilot-preview-scroll-to-block') {
                    scrollBlockIntoView(event.data.blockId);
                }

                if (event.data?.type === 'pilot-preview-field-patch') {
                    const patched = patchPreviewField(event.data);

                    window.parent.postMessage({
                        type: 'pilot-preview-field-patched',
                        patchId: event.data.patchId,
                        patched,
                    }, parentOrigin);
                }
            });

            // Page readiness is independent of optional, lazy, or broken media.
            const waitForPreviewImage = (image) => image.complete
                ? Promise.resolve(image.naturalWidth > 0)
                : new Promise(resolve => {
                    image.addEventListener('load', () => resolve(true), { once: true });
                    image.addEventListener('error', () => resolve(false), { once: true });
                });
            const inPreviewViewport = element => {
                const bounds = element.getBoundingClientRect();
                return bounds.width > 0 && bounds.height > 0
                    && bounds.bottom >= 0 && bounds.top <= window.innerHeight + 200;
            };
            if (window.parent !== window) {
                window.parent.postMessage({ type: 'pilot-preview-document-ready' }, parentOrigin);
                const media = Array.from(document.querySelectorAll('main img')).filter(image => {
                    const hasSource = image.currentSrc || image.getAttribute('src') || image.getAttribute('srcset');
                    // Browsers may defer lazy images indefinitely inside a hidden replacement frame.
                    return hasSource && inPreviewViewport(image) && (image.loading !== 'lazy' || image.complete);
                });
                const readiness = media.map(waitForPreviewImage);
                document.querySelectorAll('main [style*=background-image]').forEach(element => {
                    if (!inPreviewViewport(element)) return;
                    const matches = element.style.backgroundImage.matchAll(/url\(["']?([^"')]+)["']?\)/g);
                    for (const match of matches) {
                        const image = new Image();
                        image.src = match[1];
                        readiness.push(waitForPreviewImage(image));
                    }
                });
                let announced = false;
                const reportMediaReadiness = mediaIncomplete => {
                    window.parent.postMessage({
                        type: announced ? 'pilot-preview-media-status' : 'pilot-preview-ready',
                        renderReady: true,
                        mediaIncomplete,
                    }, parentOrigin);
                    announced = true;
                };
                // Give replacement media a short head start, but never gate a whole page on it.
                const mediaDeadline = setTimeout(() => reportMediaReadiness(true), 1200);
                Promise.all(readiness).then(results => {
                    clearTimeout(mediaDeadline);
                    reportMediaReadiness(results.some(loaded => !loaded));
                });
            }

            // Share scroll position without requiring same-origin frame access.
            let scrollReportPending = false;
            const reportPreviewScroll = () => {
                scrollReportPending = false;
                if (window.parent !== window) window.parent.postMessage({
                    type: 'pilot-preview-scroll',
                    position: { x: window.scrollX, y: window.scrollY },
                }, parentOrigin);
            };
            window.addEventListener('scroll', () => {
                if (!scrollReportPending) {
                    scrollReportPending = true;
                    requestAnimationFrame(reportPreviewScroll);
                }
            }, { passive: true });
            reportPreviewScroll();

            document.addEventListener('keydown', (event) => {
                if (window.parent === window
                    || ! (event.metaKey || event.ctrlKey)
                    || (event.code !== 'Backslash' && event.key !== '\\')) {
                    return;
                }

                event.preventDefault();
                window.parent.postMessage({
                    type: 'pilot-preview-toggle-panels',
                }, parentOrigin);
            });

            document.addEventListener('click', (event) => {
                const toolbarButton = event.target.closest('[data-pilot-action]');
                const editable = event.target.closest('[data-pilot-editable="block"]');

                if (! editable || window.parent === window) {
                    return;
                }

                event.preventDefault();
                event.stopPropagation();

                syncSelectedBlock(editable.dataset.pilotBlockId);

                window.parent.postMessage({
                    type: toolbarButton ? 'pilot-preview-block-action' : 'pilot-preview-select-block',
                    action: toolbarButton?.dataset.pilotAction,
                    blockId: Number(editable.dataset.pilotBlockId),
                    component: editable.dataset.pilotComponent,
                    componentPath: editable.dataset.pilotComponentPath,
                }, parentOrigin);
            });
        })();
    </script>
@endif
