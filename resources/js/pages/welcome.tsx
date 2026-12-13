import { Head, Link, usePage } from '@inertiajs/react';
import { dashboard, login } from '@/routes';

export default function Welcome() {
    const { auth } = usePage().props as {
        auth: {
            user: { id: number } | null;
        };
    };

    const accessRoute = auth.user ? dashboard() : login();

    return (
        <>
            <Head title="LibraHub | School Library Platform">
                <link rel="preconnect" href="https://fonts.bunny.net" />
                <link
                    href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700"
                    rel="stylesheet"
                />
            </Head>

            <div
                className="flex min-h-screen flex-col bg-[#0A0A0A] text-[#EDEDEC]"
                style={{ fontFamily: "'Instrument Sans', sans-serif" }}
            >
                {/* Navbar */}
                <header className="w-full border-b border-[#3E3E3A]/60">
                    <div className="mx-auto flex h-20 max-w-7xl items-center justify-between px-6 lg:px-8">
                        <Link href="/" className="flex items-center gap-3">
                            <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-[#F53003] text-white">
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    className="h-6 w-6"
                                    stroke="currentColor"
                                    strokeWidth="1.8"
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                >
                                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
                                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z" />
                                    <path d="M8 7h8M8 11h8" />
                                </svg>
                            </div>

                            <span className="text-xl font-semibold tracking-tight">
                                MSLS
                            </span>
                        </Link>

                        <nav className="flex items-center gap-4">
                            {auth.user ? (
                                <Link
                                    href={dashboard()}
                                    className="rounded-lg bg-[#F53003] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#FF4433]"
                                >
                                    Dashboard
                                </Link>
                            ) : (
                                <Link
                                    href={login()}
                                    className="rounded-lg border border-[#3E3E3A] px-5 py-2.5 text-sm font-semibold text-[#EDEDEC] transition hover:border-[#FF4433] hover:text-white"
                                >
                                    Sign In
                                </Link>
                            )}
                        </nav>
                    </div>
                </header>

                {/* Hero */}
                <main className="flex flex-1 items-center">
                    <section className="mx-auto grid w-full max-w-7xl items-center gap-14 px-6 py-20 lg:grid-cols-2 lg:gap-20 lg:px-8 lg:py-28">
                        {/* Hero Content */}
                        <div className="max-w-xl">
                            <h1 className="text-5xl leading-[1.08] font-semibold tracking-[-0.045em] text-[#EDEDEC] sm:text-6xl lg:text-7xl">
                                One platform.
                                <br />
                                Every library
                                <span className="text-[#FF4433]">.</span>
                            </h1>

                            <p className="mt-8 max-w-lg text-lg leading-8 text-[#A1A09A]">
                                Manage school libraries with ease. Discover
                                books, reserve titles, and simplify borrowing in
                                one place.
                            </p>

                            <div className="mt-10 flex flex-wrap items-center gap-5">
                                <Link
                                    href={accessRoute}
                                    className="group inline-flex items-center gap-3 rounded-lg bg-[#F53003] px-7 py-4 text-sm font-semibold text-white shadow-lg shadow-[#F53003]/10 transition hover:-translate-y-0.5 hover:bg-[#FF4433]"
                                >
                                    Access Library
                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        className="h-4 w-4 transition-transform group-hover:translate-x-1"
                                        stroke="currentColor"
                                        strokeWidth="2"
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                    >
                                        <path d="M5 12h14M12 5l7 7-7 7" />
                                    </svg>
                                </Link>

                                <span className="text-sm text-[#706F6C]">
                                    Your library, all in one place.
                                </span>
                            </div>
                        </div>

                        {/* Hero Image */}
                        <div className="relative mx-auto w-full max-w-xl lg:ml-auto">
                            <div className="absolute -top-6 -right-6 h-40 w-40 rounded-full border border-[#F53003]/20" />
                            <div className="absolute -bottom-8 -left-8 h-48 w-48 rounded-full border border-[#3E3E3A]/70" />

                            <div className="relative overflow-hidden rounded-2xl border border-[#3E3E3A] bg-[#161615] p-2 shadow-2xl shadow-black/40">
                                <div className="relative aspect-[4/3] overflow-hidden rounded-xl">
                                    <img
                                        src="https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=1200&q=85"
                                        alt="A welcoming library filled with bookshelves"
                                        className="h-full w-full object-cover"
                                    />

                                    <div className="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent" />

                                    <div className="absolute bottom-0 left-0 p-6 sm:p-8">
                                        <p className="text-sm font-medium text-white/70">
                                            DISCOVER. RESERVE. BORROW.
                                        </p>
                                        <h2 className="mt-2 text-2xl font-semibold tracking-tight text-white sm:text-3xl">
                                            A library without limits.
                                        </h2>
                                    </div>
                                </div>
                            </div>

                            <div className="absolute right-5 -bottom-5 rounded-xl border border-[#3E3E3A] bg-[#171717] px-5 py-3 shadow-xl sm:right-10">
                                <p className="text-xs text-[#A1A09A]">
                                    Built for
                                </p>
                                <p className="mt-0.5 text-sm font-semibold text-[#EDEDEC]">
                                    School Communities
                                </p>
                            </div>
                        </div>
                    </section>
                </main>

                {/* Footer */}
                <footer className="border-t border-[#3E3E3A]/60">
                    <div className="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-6 py-7 text-center sm:flex-row sm:px-8 sm:text-left">
                        <p className="text-sm text-[#706F6C]">
                            © {new Date().getFullYear()} LibraHub. All rights
                            reserved.
                        </p>

                        <p className="text-sm text-[#706F6C]">
                            Bringing school libraries together.
                        </p>
                    </div>
                </footer>
            </div>
        </>
    );
}
