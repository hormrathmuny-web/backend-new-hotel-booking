import PublicSiteShell from "@/components/layout/public-site-shell";

export const metadata = {
  title: "Events & Halls | StayEasy",
  description: "Explore event spaces and send an event request to StayEasy.",
};

export default function HallsLayout({ children }) {
  return <PublicSiteShell>{children}</PublicSiteShell>;
}
