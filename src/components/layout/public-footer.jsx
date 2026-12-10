import Link from "next/link";
import styles from "./public-site.module.css";

export default function PublicFooter() {
  return (
    <footer className={styles.footer}>
      <div className={styles.footerTop}>
        <Link className={styles.brand} href="/" aria-label="StayEasy home">
          <span className={styles.brandMark} aria-hidden="true">S</span>
          <span>stay<span className={styles.brandLight}>easy</span></span>
        </Link>
        <p>A calm place to stay, gather, and explore.</p>
      </div>
      <nav className={styles.footerLinks} aria-label="Footer navigation">
        <Link href="/rooms">Rooms</Link>
        <Link href="/restaurant">Restaurant</Link>
        <Link href="/skybar">Skybar</Link>
        <Link href="/halls">Events</Link>
        <Link href="/attractions">Nearby places</Link>
        <Link href="/#location">Location</Link>
        <Link href="/#contact">Contact</Link>
        <Link href="/my-account">My account</Link>
      </nav>
      <div className={styles.footerBottom}>
        <span>© {new Date().getFullYear()} StayEasy</span>
        <Link href="/#location">Find us</Link>
      </div>
    </footer>
  );
}
