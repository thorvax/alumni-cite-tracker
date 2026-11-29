import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    Clock,
    House,
    Info,
    Mail,
    MapPin,
    Megaphone,
    MessageSquare,
    Phone,
} from 'lucide-react';
import { CiteLogo, CollegeCredit } from '@/components/cite-logo';
import ThemeToggle from '@/components/survey/theme-toggle';
import { privacy } from '@/routes';
import { login, logout, mySurvey } from '@/routes/alumni';
import { show as forgotPassword } from '@/routes/alumni/forgot';
import { start as surveyStart } from '@/routes/survey';

// About and Contact scroll down to the footer sections of this page.
const navItems = [
    { label: 'Home', href: '/', icon: House, active: true },
    {
        label: 'Announcements',
        href: '/announcements',
        icon: Megaphone,
        active: false,
    },
    { label: 'About', href: '#about', icon: Info, active: false },
    { label: 'Contact', href: '#contact', icon: MessageSquare, active: false },
];

// DUMMY DATA: placeholder text for the footer. Replace it with the real
// office details and description before the system goes live.
const about = [
    'CITE Tracker is the graduate tracer system of the College of Information Technology Education (CITE) of Urdaneta City University.',
    'It helps the college keep in touch with its ACT, BLIS and BSIT graduates, learn where they work, and use their answers to improve the programs it offers.',
];

const contact = [
    {
        icon: MapPin,
        label: 'Office',
        value: 'CITE Dean’s Office, Urdaneta City University, Urdaneta City, Pangasinan',
    },
    { icon: Mail, label: 'Email', value: 'cite.tracker@example.com' },
    { icon: Phone, label: 'Phone', value: '(075) 123-4567' },
    {
        icon: Clock,
        label: 'Office hours',
        value: 'Monday to Friday, 8:00 AM – 5:00 PM',
    },
];

/**
 * One main button that says exactly where it goes:
 *  - not logged in: Log in to the survey (+ how first-time graduates activate)
 *  - logged in, not answered: Start the survey
 *  - logged in, answered: Go to My Survey
 */
function SurveyAction() {
    const { alumni } = usePage().props;

    if (!alumni) {
        return (
            <>
                <Link href={login()} className="sv-cta">
                    Log in to the survey
                    <ArrowRight size={16} aria-hidden />
                </Link>
                <p className="sv-cta-note">
                    First time here? Open the personal link we emailed you to
                    activate your account. ·{' '}
                    <Link href={forgotPassword()}>Forgot password?</Link>
                </p>
            </>
        );
    }

    return (
        <>
            <Link
                href={alumni.answered ? mySurvey() : surveyStart()}
                className="sv-cta"
            >
                {alumni.answered ? 'Go to My Survey' : 'Start the survey'}
                <ArrowRight size={16} aria-hidden />
            </Link>
            <p className="sv-cta-note">
                Logged in{alumni.last_name ? ` as ${alumni.last_name}` : ''} ·{' '}
                <Link href={logout()} as="button" className="sv-cta-link">
                    Log out
                </Link>
            </p>
        </>
    );
}

export default function Welcome() {
    return (
        <>
            <Head title="CITE Tracker" />

            <div className="sv sv-landing" data-page="landing">
                <aside className="sv-side">
                    <div>
                        <div className="sv-side-top">
                            <CiteLogo />
                        </div>

                        <nav className="sv-landing-nav" aria-label="Main">
                            {navItems.map(
                                ({ label, href, icon: Icon, active }) => (
                                    <a
                                        key={label}
                                        href={href}
                                        className="sv-landing-link"
                                        aria-current={
                                            active ? 'page' : undefined
                                        }
                                    >
                                        <Icon size={16} aria-hidden />
                                        {label}
                                    </a>
                                ),
                            )}
                        </nav>
                    </div>

                    <div className="sv-landing-credit">
                        <CollegeCredit />
                    </div>
                </aside>

                <main className="sv-landing-main">
                    <section
                        className="sv-hero"
                        style={{
                            backgroundImage:
                                "var(--sv-overlay), url('/images/ucu-cite.jpg')",
                        }}
                    >
                        <ThemeToggle />

                        <div className="sv-hero-content">
                            <div>
                                <span className="sv-pill">
                                    <i />
                                    UCU · CITE
                                </span>

                                <h1 className="sv-hero-title">
                                    Track Today,
                                    <br />
                                    <span>Empower Tomorrow</span>
                                </h1>

                                <div className="sv-cta-block">
                                    <SurveyAction />
                                </div>
                            </div>
                        </div>
                    </section>

                    <footer className="sv-site-footer">
                        <div className="sv-site-footer-grid">
                            <section id="about" aria-labelledby="about-title">
                                <h2 id="about-title">About CITE Tracker</h2>
                                {about.map((text) => (
                                    <p key={text}>{text}</p>
                                ))}
                            </section>

                            <section
                                id="contact"
                                aria-labelledby="contact-title"
                            >
                                <h2 id="contact-title">Contact Us</h2>
                                <ul className="sv-site-contact">
                                    {contact.map(
                                        ({ icon: Icon, label, value }) => (
                                            <li key={label}>
                                                <Icon size={16} aria-hidden />
                                                <span>
                                                    <strong>{label}</strong>
                                                    {value}
                                                </span>
                                            </li>
                                        ),
                                    )}
                                </ul>
                            </section>

                            {/* Also here because the sidebar is hidden on phones. */}
                            <nav aria-label="Footer">
                                <h2>Quick Links</h2>
                                <ul className="sv-site-links">
                                    <li>
                                        <Link href="/announcements">
                                            Announcements
                                        </Link>
                                    </li>
                                    <li>
                                        <Link href={login()}>
                                            Alumni log in
                                        </Link>
                                    </li>
                                    <li>
                                        <Link href={privacy()}>
                                            Data Privacy Notice
                                        </Link>
                                    </li>
                                </ul>
                            </nav>
                        </div>

                        <p className="sv-site-footer-bottom">
                            © {new Date().getFullYear()} CITE Tracker · College
                            of Information Technology Education, Urdaneta City
                            University
                        </p>
                    </footer>
                </main>
            </div>
        </>
    );
}
