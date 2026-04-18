@props(['permissions', 'selectedPermissions' => []])

<div class="permission-selection-grid animate-fade-in">
    @php
        $groupedPermissions = [];
        foreach($permissions as $permission) {
            // Logic to group by the last word (e.g., 'view users' -> 'users')
            $parts = explode(' ', $permission->name);
            $category = count($parts) > 1 ? end($parts) : 'General';
            $groupedPermissions[$category][] = $permission;
        }
    @endphp

    <div class="row">
        @foreach($groupedPermissions as $category => $items)
            <div class="col-md-6 mb-4">
                <div class="card-modern shadow-none border-0 h-100">
                    <div class="card-body permission-category p-4">
                        <div class="permission-category-title text-capitalize">
                            <i class="fas fa-shield-alt text-primary"></i>
                            {{ ___($category) }}
                        </div>
                        <div class="row">
                            @foreach($items as $permission)
                                <div class="col-12 mb-2">
                                    <div class="permission-item d-flex align-items-center">
                                        <div class="custom-control custom-checkbox custom-checkbox-modern">
                                            <input 
                                                type="checkbox" 
                                                name="permissions[]" 
                                                class="custom-control-input" 
                                                id="perm_{{ $permission->id }}" 
                                                value="{{ $permission->name }}"
                                                {{ in_array($permission->name, $selectedPermissions) ? 'checked' : '' }}
                                            >
                                            <label class="custom-control-label font-weight-normal cursor-pointer" for="perm_{{ $permission->id }}">
                                                {{ ucfirst(str_replace($category, '', $permission->name)) }} 
                                                <span class="text-muted small">({{ ___($category) }})</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

<style>
    .cursor-pointer { cursor: pointer; }
</style>
