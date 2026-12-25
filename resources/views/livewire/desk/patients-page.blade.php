<div class="vstack gap-3">
    <div class="card">
        <div class="card-body">
            <label class="form-label">بحث بالاسم أو الموبايل</label>
            <input class="form-control" type="search" wire:model.live.debounce.300ms="search">
        </div>
    </div>
    @foreach ($results as $result)
        <article class="card patient-row {{ $patient && $patient->id === $result->id ? 'is-open' : '' }}" wire:key="patient-{{ $result->id }}">
            <button class="patient-row-toggle" type="button" wire:click="choose({{ $result->id }})" aria-expanded="{{ $patient && $patient->id === $result->id ? 'true' : 'false' }}">
                <span class="patient-row-main">
                    <span class="patient-row-name">{{ $result->name }}</span>
                </span>
                <i class="ri-arrow-down-s-line patient-row-chevron"></i>
            </button>
            @if ($patient && $patient->id === $result->id)
                <div class="patient-row-body">
                    <livewire:desk.patient-identity :patient-id="$patient->id" :key="'patient-identity-'.$patient->id" />
                    @can('bookings.create')
                        <div class="patient-booking-links">
                            @foreach ($visitTypes as $type)
                                <a class="btn btn-primary" href="{{ route('desk.bookings', ['type' => $type->value, 'patient' => $patient->id]) }}">{{ $type->label() }}</a>
                            @endforeach
                        </div>
                    @endcan
                    @can('delete', $patient)
                        <button class="btn btn-outline-danger" type="button" wire:click="deletePatient" wire:confirm="حذف المريض؟">حذف</button>
                        @error('patient') <div class="text-danger">{{ $message }}</div> @enderror
                    @endcan
                    @can('patients.update')
                        <form class="vstack gap-3" wire:submit="addPhone">
                            <div>
                                <label class="form-label">موبايل إضافي</label>
                                <input class="form-control" wire:model="newPhone">
                            </div>
                            <div>
                                <label class="form-label">الصلة</label>
                                <select class="form-select" wire:model="contactLabel">
                                    @foreach ($labels as $label)
                                        <option value="{{ $label->value }}">{{ $label->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button class="btn btn-light" type="submit">إضافة الرقم</button>
                        </form>
                        @error('newPhone') <div class="text-danger">{{ $message }}</div> @enderror
                    @endcan
                    @include('livewire.desk.partials.patient-history', ['patient' => $patient])
                    <livewire:desk.patient-record :patient-id="$patient->id" kind="administrative" :key="'patient-record-'.$patient->id" />
                </div>
            @endif
        </article>
    @endforeach
</div>
