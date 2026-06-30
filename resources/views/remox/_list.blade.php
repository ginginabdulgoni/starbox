<div class="card border-0 shadow-sm mb-3">
    <div class="table-responsive">
        <table class="table table-hover table-sm align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:36px"></th>
                    <th>Nama</th>
                    <th>Host / Port</th>
                    <th>Username</th>
                    <th>Grup</th>
                    <th style="width:40px" class="text-center" title="Status sinkron ke cloud">☁️</th>
                    <th style="width:140px"></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $conn)
                <tr>
                    <td class="text-center">
                        @php
                            $colors = ['ssh' => 'primary', 'rdp' => 'purple', 'telnet' => 'success'];
                        @endphp
                        <span class="badge bg-{{ $colors[$conn->type] ?? 'secondary' }} bg-opacity-15
                                     text-{{ $colors[$conn->type] ?? 'secondary' }} rounded-pill small">
                            {{ strtoupper($conn->type) }}
                        </span>
                    </td>
                    <td>
                        <div class="fw-semibold small">{{ $conn->name }}</div>
                        <div class="text-muted" style="font-size:.75rem">
                            Disinkron {{ $conn->updated_at->diffForHumans() }}
                        </div>
                    </td>
                    <td class="font-monospace small">
                        {{ $conn->host }}<span class="text-muted">:{{ $conn->port }}</span>
                    </td>
                    <td class="small text-muted">{{ $conn->username ?: '—' }}</td>
                    <td>
                        @if ($conn->group)
                            <span class="badge bg-light text-dark border small">{{ $conn->group }}</span>
                        @else
                            <span class="text-muted small">—</span>
                        @endif
                    </td>

                    {{-- Status sinkron --}}
                    <td class="text-center">
                        <span title="✅ Tersinkron ke cloud Starbox ({{ $conn->updated_at->format('d M Y H:i') }})">
                            ✅
                        </span>
                    </td>

                    <td class="text-end" style="white-space:nowrap">
                        @if ($conn->type !== 'rdp')
                            {{-- Tombol Connect buka modal pilih mode --}}
                            <button type="button"
                                class="btn btn-sm btn-success px-2 me-1 rmx-connect-btn"
                                data-conn-id="{{ $conn->id }}"
                                data-conn-uuid="{{ $conn->uuid }}"
                                data-conn-name="{{ $conn->name }}"
                                data-terminal-url="{{ route('remox.terminal', $conn) }}"
                                data-bs-toggle="modal"
                                data-bs-target="#connectModeModal"
                                title="Pilih mode koneksi"
                                style="font-size:12px;display:inline-flex;align-items:center;gap:4px">
                                🖥️ Connect
                            </button>
                        @else
                            <span class="btn btn-sm btn-secondary px-2 me-1 disabled"
                                  title="RDP tidak didukung via web terminal"
                                  style="font-size:12px;display:inline-flex;align-items:center;gap:4px;opacity:.45">
                                🖥️ RDP
                            </span>
                        @endif
                        <button class="btn btn-sm btn-outline-secondary px-2 me-1"
                            data-bs-toggle="modal" data-bs-target="#editModal{{ $conn->id }}"
                            title="Edit koneksi"
                            style="font-size:12px">
                            ✏️
                        </button>
                        <form method="POST" action="{{ route('remox.destroy', $conn) }}"
                            class="d-inline"
                            onsubmit="return confirm('Hapus koneksi {{ addslashes($conn->name) }}?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger px-2"
                                    title="Hapus dari cloud"
                                    style="font-size:12px">
                                🗑️
                            </button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
