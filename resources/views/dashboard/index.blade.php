@extends('layouts.app')

@section('content')
<div class="d-flex flex-column gap-4 gap-lg-5">
    <section class="section-card p-4 p-lg-5 overflow-hidden">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-6">
                <div class="section-heading">OfficeIQ Pro Workspace</div>
                <h1 class="display-5 fw-semibold mb-3" style="letter-spacing: -0.04em; max-width: 10ch;">
                    Create letters faster. Manage PDFs with clarity.
                </h1>
                <p class="text-secondary fs-5 mb-4" style="max-width: 56ch;">
                    A clean business document workspace for creating branded letters, preparing signatures, editing PDFs, and expanding your workflow as your team grows.
                </p>

                <div class="d-flex flex-wrap gap-3 mb-4">
                    <a href="{{ route('letters.start') }}" class="btn btn-primary-custom">Create New Letter</a>
                    <a href="{{ route('letters.index') }}" class="btn btn-ghost-custom">Recent Letters</a>
                </div>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="page-card h-100 p-3">
                            <div class="fw-semibold mb-1">Business-ready letters</div>
                            <div class="text-muted small">Draft, edit, export and send branded letters from one place.</div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="page-card h-100 p-3">
                            <div class="fw-semibold mb-1">PDF tools that fit later</div>
                            <div class="text-muted small">Keep room for merge, crop, compress, sign and page editing workflows.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="page-card p-4 p-lg-4" style="background: linear-gradient(180deg, #ffffff 0%, #f9fafb 100%);">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <div class="fw-semibold">Quick workspace</div>
                            <div class="text-muted small">Start with the most common actions</div>
                        </div>
                        <span class="badge rounded-pill text-bg-light border text-dark px-3 py-2">Structured</span>
                    </div>

                    <div class="row g-3">
                        <div class="col-sm-6">
                            <a href="{{ route('letters.start') }}" class="page-card d-block h-100 p-3">
                                <div class="fw-semibold mb-1">Create letter</div>
                                <div class="text-muted small">Start a fresh branded letter with reusable assets.</div>
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <a href="{{ route('letters.index') }}" class="page-card d-block h-100 p-3">
                                <div class="fw-semibold mb-1">All letters</div>
                                <div class="text-muted small">Open drafts, completed files, and sent letters.</div>
                            </a>
                        </div>
                        <div class="col-sm-6">
                            <div class="page-card h-100 p-3">
                                <div class="fw-semibold mb-1">Fill & sign PDF</div>
                                <div class="text-muted small">Prepare room for signatures and form workflows.</div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="page-card h-100 p-3">
                                <div class="fw-semibold mb-1">Edit PDF</div>
                                <div class="text-muted small">Future editing tools can live here without redesigning the page.</div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 d-flex flex-wrap gap-2">
                        <span class="badge rounded-pill text-bg-light border text-dark px-3 py-2">Merge PDF</span>
                        <span class="badge rounded-pill text-bg-light border text-dark px-3 py-2">Crop PDF</span>
                        <span class="badge rounded-pill text-bg-light border text-dark px-3 py-2">Compress PDF</span>
                        <span class="badge rounded-pill text-bg-light border text-dark px-3 py-2">Delete pages</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section>
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-3">
            <div>
                <div class="section-heading mb-2">Core tools</div>
                <h2 class="h3 mb-1">Everything starts with a clean first action</h2>
                <p class="text-muted mb-0">Lead with letters today and leave room for broader PDF workflows tomorrow.</p>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="page-card h-100">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h3 class="h5 mb-1">Letter management</h3>
                            <p class="text-muted mb-0">The main workflow for business communication.</p>
                        </div>
                        <span class="badge rounded-pill text-bg-dark px-3 py-2">Primary</span>
                    </div>

                    <div class="d-grid gap-3">
                        <a href="{{ route('letters.start') }}" class="page-card p-3 d-block">
                            <div class="fw-semibold mb-1">Create New Letter</div>
                            <div class="text-muted small">Launch a new letter with subject, recipient, branding and body content.</div>
                        </a>

                        <a href="{{ route('letters.index') }}" class="page-card p-3 d-block">
                            <div class="fw-semibold mb-1">Manage saved letters</div>
                            <div class="text-muted small">Edit, delete, download PDF and send letters after saving.</div>
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="page-card h-100">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h3 class="h5 mb-1">PDF tools</h3>
                            <p class="text-muted mb-0">A modular tools area designed for gradual expansion.</p>
                        </div>
                        <span class="badge rounded-pill text-bg-light border text-dark px-3 py-2">Expandable</span>
                    </div>

                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="page-card h-100 p-3">
                                <div class="fw-semibold mb-1">Fill & sign PDF</div>
                                <div class="text-muted small">Add signer workflows later.</div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="page-card h-100 p-3">
                                <div class="fw-semibold mb-1">Edit PDF</div>
                                <div class="text-muted small">Prepare inline editing tools.</div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="page-card h-100 p-3">
                                <div class="fw-semibold mb-1">Merge PDF</div>
                                <div class="text-muted small">Combine files in one clean flow.</div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="page-card h-100 p-3">
                                <div class="fw-semibold mb-1">Crop PDF</div>
                                <div class="text-muted small">Add visual page controls later.</div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="page-card h-100 p-3">
                                <div class="fw-semibold mb-1">Compress PDF</div>
                                <div class="text-muted small">Reserve space for file optimization.</div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="page-card h-100 p-3">
                                <div class="fw-semibold mb-1">Delete pages</div>
                                <div class="text-muted small">Keep room for page-level cleanup.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section>
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="page-card h-100">
                    <div class="section-heading">Account tools</div>
                    <h3 class="h5">Assets</h3>
                    <p class="text-muted">Manage letterheads, logos and signatures for reuse across your document workflows.</p>
                    <a href="{{ route('assets.index') }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">Open Assets</a>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="page-card h-100">
                    <div class="section-heading">Administration</div>
                    <h3 class="h5">Users</h3>
                    <p class="text-muted">Keep user management available without pushing it ahead of the main product flow.</p>
                    <a href="{{ route('users.index') }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">Open Users</a>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="page-card h-100">
                    <div class="section-heading">Configuration</div>
                    <h3 class="h5">Settings</h3>
                    <p class="text-muted">Maintain a clean settings area while leaving space for pricing and account upgrades later.</p>
                    <a href="{{ route('settings.index') }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">Open Settings</a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection