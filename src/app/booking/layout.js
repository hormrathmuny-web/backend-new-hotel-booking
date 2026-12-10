import PublicSiteShell from "@/components/layout/public-site-shell";

export const metadata = {
  title: "Book a Room | StayEasy",
  description: "Choose your room and enter your stay details to book with StayEasy.",
};

export default function BookingLayout({ children }) {
  return <PublicSiteShell>{children}</PublicSiteShell>;
}
