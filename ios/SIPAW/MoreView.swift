import SwiftUI
import StoreKit

struct MoreView: View {
    @EnvironmentObject var api: API
    @State private var askLogout = false
    @State private var showPlus = false

    private let orange = Color(hex: 0xF2873A)

    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(alignment: .leading, spacing: 14) {
                    Text("More").font(.system(size: 32, weight: .heavy, design: .rounded)).foregroundStyle(orange)
                        .padding(.top, 8)

                    // Who is signed in
                    HStack(spacing: 14) {
                        Image("SipoHead").resizable().scaledToFit().frame(width: 58, height: 58)
                            .padding(4).background(Color.white, in: Circle())
                            .overlay(Circle().stroke(Color(hex: 0xFFE3C6), lineWidth: 3))
                        VStack(alignment: .leading, spacing: 2) {
                            Text(api.name.isEmpty ? "Hi there" : "Hi, \(api.name)").font(.system(size: 20, weight: .heavy, design: .rounded)).foregroundStyle(Theme.text)
                            Text("SIPO is looking after your pets").font(.system(size: 13, weight: .medium, design: .rounded)).foregroundStyle(Theme.sub)
                        }
                        Spacer(minLength: 0)
                    }
                    .padding(.vertical, 4)

                    if api.accessState == "trial" || (api.accessState == "expired" && !api.paidPlus) {
                        trialBanner
                    }

                    card("Your plan") {
                        NavigationLink { PlusView() } label: {
                            row("star.fill", .blue, "SIPAW Plus", api.planLabel)
                        }
                    }

                    card("SIPAW") {
                        web("Lost pet", "lost.php", "mappin", .red, "One tap alerts neighbours")
                        divider
                        web("Walks and daily life", "daily.php", "figure.walk", .green, "Bathroom, walks, grooming")
                        divider
                        web("Expenses", "finance.php", "wallet.bifold", .green, "What you spend on your pets")
                        divider
                        web("Rewards", "rewards.php", "pawprint.fill", .orange, "Paw coins and invite friends")
                        divider
                        web("Take the tour", "tour.php", "lightbulb", .blue, "See what SIPAW can do")
                    }

                    card("Account") {
                        web("Settings", "settings.php", "gearshape", .orange, "Profile, pets, notifications")
                        divider
                        web("Help and support", "support.php", "bubble.left", .blue, "We reply within 7 days")
                    }

                    Button { askLogout = true } label: {
                        Text("Log out").font(.system(size: 16, weight: .heavy, design: .rounded))
                            .frame(maxWidth: .infinity, minHeight: 48)
                            .background(Color.white, in: Capsule())
                            .overlay(Capsule().stroke(Theme.edge, lineWidth: 1.5))
                            .foregroundStyle(Theme.text)
                    }
                    NavigationLink { WebScreen(path: "settings.php#danger", title: "Delete my account") } label: {
                        Text("Delete my account").font(.system(size: 14, weight: .bold, design: .rounded))
                            .foregroundStyle(Color(hex: 0xD93036)).frame(maxWidth: .infinity, minHeight: 44)
                    }
                }
                .padding(.horizontal, 20)
                .padding(.bottom, 24)
            }
            .background(Theme.bg.ignoresSafeArea())
            .overlay(alignment: .top) { GeometryReader { g in Theme.bg.frame(height: g.safeAreaInsets.top).offset(y: -g.safeAreaInsets.top) }.allowsHitTesting(false) }   // keeps scrolled rows from showing under the clock
            .toolbar(.hidden, for: .navigationBar)
            .navigationDestination(isPresented: $showPlus) { PlusView() }
            .onAppear { if api.openPlus { api.openPlus = false; showPlus = true } }
            .onChange(of: api.openPlus) { _, now in if now { api.openPlus = false; showPlus = true } }
            .sheet(isPresented: $askLogout) { LogoutSheet().presentationDetents([.medium]) }
        }
    }

    enum Tint { case blue, orange, green, red
        var fg: Color { switch self { case .blue: Color(hex: 0x2E6AFF); case .orange: Color(hex: 0xF2873A); case .green: Color(hex: 0x1F9D6B); case .red: Color(hex: 0xEF3B3B) } }
        var bg: Color { switch self { case .blue: Color(hex: 0xE4ECFF); case .orange: Color(hex: 0xFFE9D3); case .green: Color(hex: 0xDDF5EA); case .red: Color(hex: 0xFFE2DC) } }
    }

    private var divider: some View { Rectangle().fill(Theme.line).frame(height: 1).padding(.leading, 56) }

    private func card<C: View>(_ title: String, @ViewBuilder _ content: () -> C) -> some View {
        VStack(alignment: .leading, spacing: 4) {
            Text(title).font(.system(size: 19, weight: .heavy, design: .rounded)).foregroundStyle(Theme.text).padding(.bottom, 4)
            content()
        }
        .padding(.horizontal, 16).padding(.vertical, 14)
        .frame(maxWidth: .infinity, alignment: .leading)
        .background(Color.white, in: RoundedRectangle(cornerRadius: 20, style: .continuous))
        .shadow(color: Color(red: 0.59, green: 0.35, blue: 0.12).opacity(0.09), radius: 13, y: 8)
    }

    private func row(_ icon: String, _ tint: Tint, _ title: String, _ detail: String) -> some View {
        HStack(spacing: 14) {
            Image(systemName: icon).font(.system(size: 19, weight: .semibold)).foregroundStyle(tint.fg)
                .frame(width: 42, height: 42).background(tint.bg, in: RoundedRectangle(cornerRadius: 12, style: .continuous))
            VStack(alignment: .leading, spacing: 1) {
                Text(title).font(.system(size: 15.5, weight: .bold, design: .rounded)).foregroundStyle(Theme.text)
                Text(detail).font(.system(size: 12.5, weight: .medium, design: .rounded)).foregroundStyle(Theme.sub)
            }
            Spacer(minLength: 0)
            Image(systemName: "chevron.right").font(.system(size: 14, weight: .bold)).foregroundStyle(Color(hex: 0xC4B3A0))
        }
        .padding(.vertical, 6)
        .contentShape(Rectangle())
    }

    private func web(_ title: String, _ path: String, _ icon: String, _ tint: Tint, _ detail: String) -> some View {
        NavigationLink { WebScreen(path: path, title: title) } label: { row(icon, tint, title, detail) }
            .buttonStyle(.plain)
    }
}

/// Plus, bought with Apple In-App Purchase.
extension MoreView {
    /// Free trial at a glance: days left with a small bar, or "trial ended" with the way to Plus.
    var trialBanner: some View {
        let ended = api.accessState == "expired"
        let left = max(0, api.trialDaysLeft ?? 0)
        let total = max(1, api.trialDays)
        return Button { showPlus = true } label: {
            VStack(alignment: .leading, spacing: 10) {
                HStack(spacing: 12) {
                    Image(systemName: ended ? "exclamationmark.circle.fill" : "gift.fill").font(.system(size: 22, weight: .semibold))
                        .foregroundStyle(ended ? Color(hex: 0xB4232A) : orange)
                    VStack(alignment: .leading, spacing: 2) {
                        Text(ended ? "Your free trial has ended" : "Free trial: \(left) \(left == 1 ? "day" : "days") left")
                            .font(.system(size: 17, weight: .heavy, design: .rounded)).foregroundStyle(Theme.text)
                        Text(ended ? "Subscribe to keep SIPO and your pet's care going" : "Everything is on. Plus keeps it going after.")
                            .font(.system(size: 13, weight: .medium, design: .rounded)).foregroundStyle(Theme.sub)
                    }
                    Spacer(minLength: 0)
                    Image(systemName: "chevron.right").font(.system(size: 14, weight: .bold)).foregroundStyle(Theme.sub)
                }
                if !ended {
                    GeometryReader { g in
                        ZStack(alignment: .leading) {
                            Capsule().fill(Color(hex: 0xFFE3C6))
                            Capsule().fill(orange).frame(width: g.size.width * CGFloat(min(total, max(0, total - left))) / CGFloat(total))
                        }
                    }
                    .frame(height: 8)
                    .accessibilityHidden(true)
                }
            }
            .padding(16)
            .background(ended ? Color(hex: 0xFDECEC) : Color(hex: 0xFFF3E6), in: RoundedRectangle(cornerRadius: 20, style: .continuous))
            .overlay(RoundedRectangle(cornerRadius: 20, style: .continuous).stroke(ended ? Color(hex: 0xF3B7B7) : Color(hex: 0xF7C99A), lineWidth: 1.5))
        }
        .buttonStyle(.plain)
        .accessibilityHint("Opens SIPAW Plus")
    }
}

struct PlusView: View {
    @EnvironmentObject var api: API
    @EnvironmentObject var store: StoreManager
    @State private var redeem = false
    @Environment(\.openURL) private var openURL
    private typealias Tint = MoreView.Tint

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 14) {
                // Header: SIPO, title, where you stand
                VStack(spacing: 8) {
                    Image("SipoHead").resizable().scaledToFit().frame(width: 86, height: 86)
                        .padding(6).background(Color.white, in: Circle())
                        .overlay(Circle().stroke(Color(hex: 0xFFE3C6), lineWidth: 4))
                    Text("SIPAW Plus").font(.system(size: 30, weight: .heavy, design: .rounded)).foregroundStyle(Color(hex: 0xF2873A))
                    Text(api.planLabel).font(.system(size: 13, weight: .heavy, design: .rounded))
                        .padding(.horizontal, 12).padding(.vertical, 5)
                        .background(api.paidPlus ? Tint.green.bg : Tint.orange.bg, in: Capsule())
                        .foregroundStyle(api.paidPlus ? Color(hex: 0x16774F) : Color(hex: 0xB55A12))
                }
                .frame(maxWidth: .infinity)
                .padding(.bottom, 4)

                card("What you get") {
                    perk("bubble.left.and.bubble.right.fill", .blue, "SIPO without limits", "Ask anything, any time")
                    perk("pawprint.fill", .orange, "Up to 3 pets", "Each with its own health and routines")
                    perk("heart.text.square.fill", .red, "Health and lab results", "SIPO reads them and explains")
                    perk("figure.walk", .green, "Routines and walks", "Reminders before anything is due")
                    perk("mappin", .red, "Lost pet alerts", "Neighbours help you search")
                }

                if api.paidPlus {
                    card("Your subscription") {
                        HStack(spacing: 14) {
                            icon("checkmark.seal.fill", .green)
                            VStack(alignment: .leading, spacing: 1) {
                                Text("Plus is active").font(.system(size: 15.5, weight: .bold, design: .rounded)).foregroundStyle(Theme.text)
                                if let e = api.planExpires { Text(api.applePlus ? "Current period ends \(String(e.prefix(10))), billed by Apple" : "Active until \(String(e.prefix(10)))").font(.system(size: 12.5, weight: .medium, design: .rounded)).foregroundStyle(Theme.sub) }
                            }
                        }
                    }
                }

                // Price and the one main button. Someone who already has Plus is never offered a second subscription.
                if !api.paidPlus { VStack(spacing: 10) {
                    if let p = store.product {
                        HStack(alignment: .firstTextBaseline, spacing: 4) {
                            Text(p.displayPrice).font(.system(size: 30, weight: .heavy, design: .rounded)).foregroundStyle(Theme.text)
                            Text("/ month").font(.system(size: 15, weight: .semibold, design: .rounded)).foregroundStyle(Theme.sub)
                        }
                        Button { Task { await store.buy() } } label: {
                            HStack(spacing: 8) { if store.busy { ProgressView().tint(.white) }; Text("Subscribe").font(.system(size: 17, weight: .heavy, design: .rounded)) }
                                .frame(maxWidth: .infinity, minHeight: 50).background(Theme.blue, in: Capsule()).foregroundStyle(.white)
                        }.disabled(store.busy)
                        Text("SIPAW Plus, 1 month. Renews monthly on your Apple ID. Cancel any time.").font(.system(size: 12.5, weight: .medium, design: .rounded)).foregroundStyle(Theme.sub)
                    } else if store.message.isEmpty {
                        ProgressView().padding(.vertical, 20)
                    }
                    if !store.message.isEmpty {
                        Text(store.message).font(.system(size: 13, weight: .semibold, design: .rounded))
                            .foregroundStyle(store.failed ? Color(hex: 0xB4232A) : Theme.text).multilineTextAlignment(.center)
                    }
                    if store.product == nil && !store.message.isEmpty {
                        Button { Task { await store.loadProduct() } } label: {
                            Text("Try again").font(.system(size: 15, weight: .heavy, design: .rounded))
                                .padding(.horizontal, 22).frame(minHeight: 42).background(Theme.blue, in: Capsule()).foregroundStyle(.white)
                        }.disabled(store.busy)
                    }
                }
                .padding(16).frame(maxWidth: .infinity)
                .background(Color.white, in: RoundedRectangle(cornerRadius: 20, style: .continuous))
                .shadow(color: Color(red: 0.59, green: 0.35, blue: 0.12).opacity(0.09), radius: 13, y: 8)
                } else if !store.message.isEmpty {
                    Text(store.message).font(.system(size: 13, weight: .semibold, design: .rounded))
                        .foregroundStyle(store.failed ? Color(hex: 0xB4232A) : Theme.text).frame(maxWidth: .infinity)
                }

                card("Manage") {
                    action("gift.fill", .orange, "Redeem a code", "Offer or gift code") { redeem = true }
                    divider
                    action("arrow.clockwise", .blue, "Restore purchases", "Bought on another device?") { Task { await store.restore() } }
                    divider
                    action("xmark.circle", .red, "Manage or cancel subscription", "Opens your Apple subscriptions") { openURL(URL(string: "https://apps.apple.com/account/subscriptions")!) }
                }

                Text("Payment is charged to your Apple ID at confirmation of purchase. The subscription renews automatically each month unless it is canceled at least 24 hours before the end of the current period. You can manage or cancel it in Settings, your name, Subscriptions. Prices include any taxes Apple applies in your country.")
                    .font(.system(size: 11.5, weight: .medium, design: .rounded)).foregroundStyle(Theme.sub)
                HStack(spacing: 18) {
                    Link("Terms of Use (EULA)", destination: URL(string: "https://www.apple.com/legal/internet-services/itunes/dev/stdeula/")!)
                    Link("Privacy Policy", destination: api.url("legal.php?doc=privacy"))
                }.font(.system(size: 13, weight: .bold, design: .rounded)).tint(Theme.blue)
            }
            .padding(.horizontal, 20).padding(.bottom, 24)
        }
        .background(Theme.bg.ignoresSafeArea())
        .overlay(alignment: .top) { GeometryReader { g in Theme.bg.frame(height: g.safeAreaInsets.top).offset(y: -g.safeAreaInsets.top) }.allowsHitTesting(false) }
        .navigationTitle("")
        .navigationBarTitleDisplayMode(.inline)
        .offerCodeRedemption(isPresented: $redeem) { _ in Task { await store.syncEntitlements() } }
        .task { if store.product == nil { await store.loadProduct() } }
    }

    private var divider: some View { Rectangle().fill(Theme.line).frame(height: 1).padding(.leading, 56) }

    private func icon(_ name: String, _ t: Tint) -> some View {
        Image(systemName: name).font(.system(size: 18, weight: .semibold)).foregroundStyle(t.fg)
            .frame(width: 42, height: 42).background(t.bg, in: RoundedRectangle(cornerRadius: 12, style: .continuous))
    }

    private func card<C: View>(_ title: String, @ViewBuilder _ content: () -> C) -> some View {
        VStack(alignment: .leading, spacing: 4) {
            Text(title).font(.system(size: 19, weight: .heavy, design: .rounded)).foregroundStyle(Theme.text).padding(.bottom, 4)
            content()
        }
        .padding(.horizontal, 16).padding(.vertical, 14)
        .frame(maxWidth: .infinity, alignment: .leading)
        .background(Color.white, in: RoundedRectangle(cornerRadius: 20, style: .continuous))
        .shadow(color: Color(red: 0.59, green: 0.35, blue: 0.12).opacity(0.09), radius: 13, y: 8)
    }

    private func perk(_ i: String, _ t: Tint, _ title: String, _ detail: String) -> some View {
        HStack(spacing: 14) {
            icon(i, t)
            VStack(alignment: .leading, spacing: 1) {
                Text(title).font(.system(size: 15.5, weight: .bold, design: .rounded)).foregroundStyle(Theme.text)
                Text(detail).font(.system(size: 12.5, weight: .medium, design: .rounded)).foregroundStyle(Theme.sub)
            }
            Spacer(minLength: 0)
        }.padding(.vertical, 5)
    }

    private func action(_ i: String, _ t: Tint, _ title: String, _ detail: String, _ run: @escaping () -> Void) -> some View {
        Button(action: run) {
            HStack(spacing: 14) {
                icon(i, t)
                VStack(alignment: .leading, spacing: 1) {
                    Text(title).font(.system(size: 15.5, weight: .bold, design: .rounded)).foregroundStyle(Theme.text)
                    Text(detail).font(.system(size: 12.5, weight: .medium, design: .rounded)).foregroundStyle(Theme.sub)
                }
                Spacer(minLength: 0)
                Image(systemName: "chevron.right").font(.system(size: 14, weight: .bold)).foregroundStyle(Color(hex: 0xC4B3A0))
            }.padding(.vertical, 6).contentShape(Rectangle())
        }
        .buttonStyle(.plain)
        .disabled(store.busy)
    }
}

/// Log out asks once, with SIPO waving goodbye (same as the website).
struct LogoutSheet: View {
    @EnvironmentObject var api: API
    @Environment(\.dismiss) private var dismiss
    var body: some View {
        VStack(spacing: 12) {
            Image("SipoWave").resizable().scaledToFit().frame(height: 170).accessibilityLabel("SIPO waving goodbye")
            Text("Leaving already?").font(.title2.weight(.black))
            Text("I’ll keep your pet’s records safe until you come back.").multilineTextAlignment(.center).foregroundStyle(Theme.sub)
            Button { dismiss() } label: {
                Text("Stay").font(.body.weight(.heavy)).frame(maxWidth: .infinity, minHeight: 50)
                    .background(Theme.blue, in: RoundedRectangle(cornerRadius: 18)).foregroundStyle(.white)
            }
            Button { Task { await api.logout() } } label: {
                Text("Log out").font(.body.weight(.heavy)).frame(maxWidth: .infinity, minHeight: 50)
                    .overlay(RoundedRectangle(cornerRadius: 18).stroke(Theme.edge, lineWidth: 1.5)).foregroundStyle(Theme.text)
            }
        }
        .padding(24)
        .frame(maxWidth: .infinity, maxHeight: .infinity)
        .background(Theme.bg)
    }
}
