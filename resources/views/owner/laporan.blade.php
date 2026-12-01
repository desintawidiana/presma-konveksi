
@extends('layout.owner')

@section('title', 'Laporan & Analitik | Owner')

@section('content')

@vite('resources/css/owner/laporan.css')

<main class="owner-main owner-report-page">

    <div class="owner-page-heading">
        <div>
            <h1>Laporan & Analitik</h1>
            <p>Rekap operasional Presma Konveksi · Data demo</p>
        </div>
    </div>

    <div class="owner-card report-controls">

        <div class="owner-toolbar">

            <input type="month" id="month">

            <label class="owner-search">
                <span class="material-symbols-outlined">search</span>
                <input
                    id="search"
                    placeholder="Cari laporan...">
            </label>

            <div class="report-actions">
                <button
                    class="owner-btn"
                    id="export-pdf"
                    type="button">
                    PDF
                </button>

                <button
                    class="owner-btn"
                    id="export"
                    type="button">
                    Excel
                </button>
            </div>

        </div>

        <div
            id="tabs"
            class="owner-filters"
            role="tablist">
        </div>

    </div>

    <section
        class="owner-grid owner-metrics"
        id="metrics">
    </section>

    <section class="owner-card">

        <div class="owner-panel report-section-heading">
            <div>
                <span class="report-kicker">
                    REKAP OPERASIONAL
                </span>

                <h2 id="heading"></h2>

                <p id="heading-description"></p>
            </div>

            <span class="report-heading-icon material-symbols-outlined">
                assessment
            </span>
        </div>

        <div class="owner-table-wrap">

            <table class="owner-table">

                <thead id="head"></thead>

                <tbody id="body"></tbody>

            </table>

        </div>

        <div
            class="owner-table-footer"
            id="pagination">
        </div>

    </section>

    <dialog id="detail">

        <button
            class="detail-close"
            type="button"
            aria-label="Tutup"
            onclick="this.parentElement.close()">
            ×
        </button>

        <div id="detailBody"></div>

    </dialog>

</main>

@vite('resources/js/owner/laporan.js')

@endsection
