<aside
    id="fmb-timer"
    class="fmb-timer"
    data-mode="{{ $timer['mode'] }}"
    data-type="{{ $timer['type'] ?? 'idle' }}"
    data-remaining="{{ $timer['remaining_seconds'] }}"
    data-total="{{ $timer['total_seconds'] }}"
    data-ends-at="{{ $timer['ends_at'] }}"
    data-server-now="{{ $timer['server_now'] }}"
    data-sound="{{ $sound ? '1' : '0' }}"
    wire:key="fmb-timer"
>
    <div class="fmb-timer-card">
        <div class="fmb-timer-head">
            <button type="button" class="fmb-timer-drag" aria-label="Mover temporizador">⠿</button>
            <span class="fmb-timer-label">
                @if ($timer['type'] === 'focus')
                    Enfoque · Ronda {{ $round }}/{{ $rounds }}
                @elseif ($timer['type'] === 'break')
                    Descanso {{ $breakIsLong ? 'largo' : 'corto' }}
                @else
                    Enfoque
                @endif
            </span>
            <span class="fmb-timer-pct">{{ $progress?->percent() ?? 0 }}% total</span>
        </div>

        @if ($timer['mode'] === 'running')
            <div class="fmb-timer-clock" data-timer-clock>--:--</div>
            <div class="fmb-timer-bar"><i data-timer-bar style="width: 100%"></i></div>

            @if ($timer['type'] === 'break')
                <div class="fmb-timer-step">
                    Ronda {{ $round }}/{{ $rounds }} · agua, estirar, mirar lejos.
                </div>
                <button type="button" class="fmb-timer-stop" wire:click="skipBreak">Saltar descanso</button>
            @else
                <div class="fmb-timer-step">{{ $timerItem?->title ?? 'Sin paso actual' }}</div>
                <button type="button" class="fmb-timer-stop" wire:click="stopTimer">Parar</button>
            @endif
        @elseif ($timer['mode'] === 'over' && $timer['type'] === 'break')
            <div class="fmb-timer-over">
                <strong>Descanso terminado.</strong>
                <p>Ronda {{ $round }}/{{ $rounds }}. ¿Empezamos otro bloque?</p>
                <div class="fmb-timer-actions">
                    <button type="button" class="fmb-timer-primary" wire:click="startNextFocus">Empezar enfoque</button>
                    <button type="button" wire:click="skipBreak">Saltar</button>
                </div>
            </div>
        @elseif ($timer['mode'] === 'over')
            <div class="fmb-timer-over">
                <strong>Tiempo cumplido.</strong>
                <p>Levántate, agua, 5 minutos. Ronda {{ $round }}/{{ $rounds }}.</p>
                <div class="fmb-timer-actions">
                    <button type="button" class="fmb-timer-primary" wire:click="timerDone">Sí, hecho</button>
                    <button type="button" wire:click="extendTimer">10 min más</button>
                    <button type="button" wire:click="restNow">Descansar</button>
                </div>
            </div>
        @else
            <div class="fmb-timer-idle-label">Empieza un bloque</div>
            <div class="fmb-timer-blocks">
                @foreach ($blocks as $minutes)
                    <button type="button" class="fmb-timer-block {{ $loop->index === 1 ? 'is-primary' : '' }}" wire:click="startTimer({{ $minutes }})">
                        {{ $minutes }} min
                    </button>
                @endforeach
            </div>
            <div class="fmb-timer-step">{{ $timerItem?->title ?? 'Sin paso actual' }}</div>
        @endif
    </div>
</aside>
