import PublicSiteShell from "@/components/layout/public-site-shell";

export const metadata = {
  title: "Rooms & Suites | StayEasy",
  description: "Explore room types, check dates, and choose a comfortable stay at StayEasy.",
};

export default function RoomsLayout({ children }) {
  return <PublicSiteShell>{children}</PublicSiteShell>;
}
