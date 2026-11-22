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
	// يجمع نتائج البحث النصي مع مرشح حالة الشهادة.
	get filteredRecords() {
		const query = this.search.trim().toLocaleLowerCase('ar');

		return this.records.filter((record) => {
			const matchesQuery = !query || [record.name, record.studentId, record.degree, record.major]
				.some((value) => value.toLocaleLowerCase('ar').includes(query));
			const matchesStatus = this.filter === 'all' || record.status === this.filter;

			return matchesQuery && matchesStatus;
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
Alpine.data('certificateWizard', (students = []) => ({
	// step يحدد القسم الحالي؛ form يجمع قيم الطالب والمؤهل.
	step: 1,
	message: '',
	form: {
		name: '', studentId: '', email: '', degree: 'بكالوريوس', faculty: '',
		major: '', gpa: '', graduationDate: '', honors: 'ممتاز',
	},
	students,
	selectedStudentId: '',
	// ينسخ بيانات الطالب المختار إلى حقول المراجعة.
	selectStudent() {
		const student = this.students.find((item) => String(item.id) === String(this.selectedStudentId));
		if (!student) {
			this.form.name = '';
			this.form.studentId = '';
			this.form.email = '';
			return;
		}
		this.form.name = student.name;
		this.form.studentId = student.student_number;
		this.form.email = student.email;
	},
	// يتحقق من متطلبات الخطوة الحالية قبل الانتقال إلى التالية.
	nextStep() {
		const required = this.step === 1
			? [this.form.name, this.form.studentId, this.form.email]
			: [this.form.faculty, this.form.major, this.form.graduationDate];

		if (required.some((value) => !value.trim())) {
			this.message = 'أكمل البيانات المطلوبة للمتابعة.';
			return;
		}

		this.message = '';
		this.step += 1;
	},
}));

Alpine.start();
