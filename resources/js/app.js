import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

// حالة لوحة الجامعة: البحث والتصفية والتنبيه وسجلات الشهادات.
Alpine.data('verixaDashboard', (records = []) => ({
	// حالة القوائم والمرشحات والتنبيه الظاهر للمستخدم.
	menuOpen: false,
	activeNav: 'home',
	search: '',
	filter: 'all',
	degreeFilter: '',
	majorFilter: '',
	toast: '',
	toastTimer: null,
	// تاريخ محلي للعرض ومصدر صفوف السجل.
	today: new Intl.DateTimeFormat('ar-YE', {
		weekday: 'long',
		day: 'numeric',
		month: 'long',
		year: 'numeric',
	}).format(new Date()),
	records,
	// يجمع البحث ومرشحات المؤهل والتخصص والحالة.
	get filteredRecords() {
		const query = this.search.trim().toLocaleLowerCase('ar');

		return this.records.filter((record) => {
			const matchesQuery = !query || [record.name, record.studentId, record.degree, record.major]
				.some((value) => value.toLocaleLowerCase('ar').includes(query));
			const matchesStatus = this.filter === 'all' || record.status === this.filter;
			const matchesDegree = !this.degreeFilter || record.degree === this.degreeFilter;
			const matchesMajor = !this.majorFilter || record.major === this.majorFilter;

			return matchesQuery && matchesStatus && matchesDegree && matchesMajor;
		});
	},
	// يظهر التنبيه مؤقتًا ثم يمسح قيمته.
	notify(message) {
		this.toast = message;
		window.clearTimeout(this.toastTimer);
		this.toastTimer = window.setTimeout(() => { this.toast = ''; }, 3200);
	},
}));

// حالة معالج الإصدار: اختيار الطالب، والتحقق من بيانات كل خطوة، ثم الانتقال.
Alpine.data('certificateWizard', (students = [], selectedStudentId = null) => ({
	// step يحدد القسم الحالي؛ form يجمع قيم الطالب والمؤهل.
	step: 1,
	message: '',
	form: {
		name: '', studentId: '', email: '', enrollmentYear: '', degree: 'بكالوريوس', faculty: '',
		major: '', gpa: '', graduationDate: '', honors: 'ممتاز',
	},
	students,
	selectedStudentId: selectedStudentId ? String(selectedStudentId) : '',
	init() {
		if (this.selectedStudentId) {
			this.selectStudent();
		}
	},
	// ينسخ بيانات الطالب المختار إلى حقول المراجعة.
	selectStudent() {
		this.message = '';
		const student = this.students.find((item) => String(item.id) === String(this.selectedStudentId));
		if (!student) {
			this.form.name = '';
			this.form.studentId = '';
			this.form.email = '';
			this.form.enrollmentYear = '';
			return;
		}
		this.form.name = student.name;
		this.form.studentId = student.student_number;
		this.form.email = student.email;
		this.form.enrollmentYear = student.enrollment_year ?? '';
	},
	// يتحقق من متطلبات الخطوة الحالية قبل الانتقال إلى التالية.
	nextStep() {
		const requiredFields = this.step === 1
			? [
				{ label: 'اختر الطالب المسجل', value: this.selectedStudentId },
				{ label: 'الاسم الكامل', value: this.form.name },
				{ label: 'الرقم الأكاديمي', value: this.form.studentId },
				{ label: 'البريد الجامعي', value: this.form.email },
			]
			: [
				{ label: 'الكلية', value: this.form.faculty },
				{ label: 'التخصص', value: this.form.major },
				{ label: 'تاريخ التخرج', value: this.form.graduationDate },
			];

		const missingFields = requiredFields
			.filter((field) => String(field.value ?? '').trim() === '')
			.map((field) => field.label);

		if (missingFields.length > 0) {
			this.message = `بيانات ناقصة: ${[...new Set(missingFields)].join('، ')}.`;
			return;
		}

		if (this.step === 2 && this.form.graduationDate) {
			const today = new Date();
			const graduation = new Date(`${this.form.graduationDate}T00:00:00`);
			if (graduation > today) {
				this.message = 'تاريخ التخرج غير صحيح: يجب أن يكون اليوم أو قبل اليوم.';
				return;
			}
		}

		if (this.step === 2 && this.form.gpa !== '' && !Number.isFinite(Number(this.form.gpa))) {
			this.message = 'المعدل التراكمي غير صحيح: أدخل رقمًا مثل 3.75.';
			return;
		}

		if (this.step === 2 && this.form.gpa !== '') {
			const gpa = Number(this.form.gpa);
			if (gpa < 0 || gpa > 4) {
				this.message = 'المعدل التراكمي غير صحيح: أدخل قيمة بين 0 و 4.';
				return;
			}
		}

		if (this.step === 3) {
			return;
		}

		this.message = '';
		this.step += 1;
	},
}));

Alpine.start();
