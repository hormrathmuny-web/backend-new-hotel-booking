import PublicSiteShell from "@/components/layout/public-site-shell";

export const metadata = {
  title: "Skybar | StayEasy",
  description: "Discover the StayEasy rooftop skybar and reserve a table.",
};

export default function SkybarLayout({ children }) {
  return <PublicSiteShell>{children}</PublicSiteShell>;
}
