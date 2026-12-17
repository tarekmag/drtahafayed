@can('queue.reorder')
    @if ($booking->status === \App\Enums\BookingStatus::Arrived)
        <div class="vstack gap-2">
            <div>
                <label class="form-label">سبب تغيير هذا الدور</label>
                <select class="form-select" wire:model="reasons.{{ $booking->id }}">
                    @foreach (\App\Enums\QueuePriorityReason::cases() as $item)
                        <option value="{{ $item->value }}">{{ $item->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">ملاحظة لهذا المريض</label>
                <input class="form-control" wire:model="notes.{{ $booking->id }}" placeholder="سبب التقديم أو التأخير">
            </div>
            <div class="patient-row-actions">
                <button class="btn btn-soft-secondary" type="button" wire:click="move({{ $booking->id }}, -1)">تقديم</button>
                <button class="btn btn-soft-secondary" type="button" wire:click="move({{ $booking->id }}, 1)">تأخير</button>
            </div>
        </div>
        @error('reasons.'.$booking->id) <div class="text-danger small mt-1">{{ $message }}</div> @enderror
        @error('notes.'.$booking->id) <div class="text-danger small mt-1">{{ $message }}</div> @enderror
    @endif
@endcan
