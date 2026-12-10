import Link from "next/link";
import styles from "./public-site.module.css";

const diningLinks = [
  { href: "/restaurant", label: "Restaurant" },
  { href: "/skybar", label: "Skybar" },
];

export default function PublicHeader() {
  return (
    <header className={styles.header}>
      <Link className={styles.brand} href="/" aria-label="StayEasy home">
        <span className={styles.brandMark} aria-hidden="true">S</span>
        <span>stay<span className={styles.brandLight}>easy</span></span>
      </Link>

      <nav className={styles.desktopNav} aria-label="Main navigation">
        <Link href="/rooms">Rooms</Link>
        <details className={styles.diningMenu}>
          <summary>Dining</summary>
          <div className={styles.diningPopover}>
            {diningLinks.map((item) => <Link href={item.href} key={item.href}>{item.label}</Link>)}
          </div>
        </details>
        <Link href="/halls">Events</Link>
        <Link href="/attractions">Explore</Link>
        <Link href="/#story">About</Link>
      </nav>

      <Link className={styles.bookButton} href="/rooms#availability">Book Now</Link>

      <details className={styles.mobileMenu}>
        <summary aria-label="Open navigation menu"><span /><span /><span /></summary>
        <nav aria-label="Mobile navigation">
          <Link href="/rooms">Rooms</Link>
          <span className={styles.mobileGroup}>Dining</span>
          {diningLinks.map((item) => <Link className={styles.mobileNested} href={item.href} key={item.href}>{item.label}</Link>)}
          <Link href="/halls">Events</Link>
          <Link href="/attractions">Explore</Link>
          <Link href="/#story">About</Link>
          <Link href="/my-account">My account</Link>
        </nav>
      </details>
    </header>
  );
}
