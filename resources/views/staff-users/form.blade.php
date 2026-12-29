<form class="staff-user-form request-form" method="POST" action="{{ $action }}">
    @csrf
    @if ($method !== 'POST') @method($method) @endif
    <section class="request-form-section">
        <div class="form-section-title"><span>01</span><div><h2>بيانات الموظف</h2><p>لا يُسمح بإنشاء حساب مدير من هذه الشاشة.</p></div></div>
        <div class="request-form-grid">
            <label class="request-field">الاسم الكامل
                <input name="name" value="{{ old('name', $staffUser?->name) }}" maxlength="255" autocomplete="name" required>
            </label>
            <label class="request-field">البريد الإلكتروني
                <input name="email" type="email" value="{{ old('email', $staffUser?->email) }}" maxlength="255" autocomplete="email" required>
            </label>
            <label class="request-field">كلمة المرور{{ $staffUser ? ' الجديدة (اتركها فارغة دون تغيير)' : ' الأولية' }}
                <input name="password" type="password" minlength="12" autocomplete="new-password" {{ $staffUser ? '' : 'required' }}>
                <small class="field-help">12 حرفًا على الأقل. أدخل كلمة مرور جديدة عند الرغبة في إعادة التعيين.</small>
            </label>
            <label class="request-field">تأكيد كلمة المرور
                <input name="password_confirmation" type="password" minlength="12" autocomplete="new-password" {{ $staffUser ? '' : 'required' }}>
            </label>
            @if ($staffUser)
                <label class="request-field">حالة الحساب
                    <select name="is_active" required>
                        <option value="1" @selected((string) old('is_active', (int) $staffUser->is_active) === '1')>نشط — يمكنه تسجيل الدخول</option>
                        <option value="0" @selected((string) old('is_active', (int) $staffUser->is_active) === '0')>موقوف — يمنع الدخول فورًا</option>
                    </select>
                </label>
            @endif
        </div>
    </section>

    <section class="request-form-section">
        <div class="form-section-title"><span>02</span><div><h2>صلاحيات الوصول</h2><p>اختر وحدات النظام التي يحتاجها الموظف لأداء عمله. لا تمنح صلاحيات إلا عند الحاجة.</p></div></div>
        <fieldset class="staff-permissions">
            <legend class="sr-only">صلاحيات الموظف</legend>
            @foreach ($permissions as $permission => $label)
                <label class="staff-permission-option">
                    <input type="checkbox" name="permissions[]" value="{{ $permission }}" @checked(in_array($permission, $selectedPermissions, true))>
                    <span class="staff-permission-check" aria-hidden="true"></span>
                    <span class="staff-permission-copy"><strong>{{ $label }}</strong><small>{{ [
                        'view-dashboard' => 'مشاهدة لوحة الجامعة وملخص السجل.',
                        'issue-certificates' => 'إنشاء الشهادات وإصدارها وعرض ملفاتها وربطها بسجل التوثيق.',
                        'manage-certificate-requests' => 'استعراض الطلبات وإسنادها ومراجعتها وتحديث حالتها وملاحظاتها.',
                        'manage-students' => 'إنشاء حسابات الطلاب والاطلاع على قائمة الطلاب.',
                        'manage-payments' => 'تعديل الرسوم وإدارة إعداداتها وفتح الشهادات أو إلغاء فتحها يدويًا.',
                    ][$permission] }}</small></span>
                </label>
            @endforeach
        </fieldset>
        @if ($staffUser)
            <div class="staff-admin-notice">لا يمكن لهذا النموذج تعديل حسابات المدير أو منح صلاحية إدارة حسابات الموظفين. هذه الصلاحية للمدير فقط.</div>
        @endif
    </section>

    <div class="request-form-actions">
        <a class="secondary-button" href="{{ route('staff-users.index') }}">إلغاء</a>
        <button class="primary-action" type="submit">{{ $staffUser ? 'حفظ تعديلات الموظف' : 'إنشاء حساب الموظف' }} <span>✓</span></button>
    </div>
</form>
