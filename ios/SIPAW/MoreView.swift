import SwiftUI
import StoreKit

struct MoreView: View {
    @EnvironmentObject var api: API
    @State private var askLogout = false
    @State private var showPlus = false

    var body: some View {
        NavigationStack {
            List {
                Text("More").font(.system(size: 40, weight: .heavy, design: .rounded)).foregroundStyle(Color(hex: 0xF2873A))
                    .listRowBackground(Color.clear).listRowSeparator(.hidden)
                Section {
                    HStack(spacing: 14) {
                        Image("SipoWave").resizable().scaledToFit().frame(width: 64, height: 80)
                        VStack(alignment: .leading, spacing: 4) {
                            Wordmark(width: 82)
                            Text(api.name.isEmpty ? "Your pet’s companion" : "Hi, \(api.name)").font(.headline)
                        }
                    }
                }
                Section("Your plan") {
                    NavigationLink { PlusView() } label: {
                        HStack(spacing: 12) {
                            RoleIcon(role: .coin)
                            Text("SIPAW Plus")
                            Spacer()
                            Text(api.planLabel).foregroundStyle(.secondary)
                        }
                    }
                }
                Section("SIPAW") {
                    link("Lost pet", "lost.php", .police)
                    link("Walks and daily life", "daily.php", .plain)
                    link("Expenses", "finance.php", .accountant)
                    link("Rewards", "rewards.php", .coin)
                    link("Take the tour", "tour.php", .waiter)
                }
                Section("Account") {
                    link("Settings", "settings.php", .helmet)
                    link("Help and support", "support.php", .helmet)
                    NavigationLink { WebScreen(path: "settings.php#danger", title: "Delete my account") } label: {
                        Label("Delete my account", systemImage: "trash")
                    }
                    Button(role: .destructive) { askLogout = true } label: { Label("Log out", systemImage: "rectangle.portrait.and.arrow.right") }
                }
            }
            .scrollContentBackground(.hidden)
            .background(Theme.bg.ignoresSafeArea())
            .toolbar(.hidden, for: .navigationBar)
            .navigationDestination(isPresented: $showPlus) { PlusView() }
            .onAppear { if api.openPlus { api.openPlus = false; showPlus = true } }
            .onChange(of: api.openPlus) { _, now in if now { api.openPlus = false; showPlus = true } }
            .sheet(isPresented: $askLogout) { LogoutSheet().presentationDetents([.medium]) }
        }
    }

    private func link(_ title: String, _ path: String, _ role: SipoRole) -> some View {
        NavigationLink { WebScreen(path: path, title: title) } label: {
            HStack(spacing: 12) { RoleIcon(role: role); Text(title) }
        }
    }
}

/// Plus, bought with Apple In-App Purchase.
struct PlusView: View {
    @EnvironmentObject var api: API
    @EnvironmentObject var store: StoreManager
    @State private var redeem = false
    @Environment(\.openURL) private var openURL

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 16) {
                RoleIcon(role: .coin, size: 110).frame(maxWidth: .infinity)
                Text("SIPAW Plus").font(.system(size: 28, weight: .heavy, design: .rounded)).foregroundStyle(Color(hex: 0xF2873A))
                Text("Everything in SIPAW for your pets: SIPO without limits, up to 3 pets, health and lab results, routines, walks, vet links and Lost pet alerts.").font(.subheadline).foregroundStyle(.secondary)

                if api.paidPlus {
                    VStack(alignment: .leading, spacing: 6) {
                        Label("Plus is active", systemImage: "checkmark.seal.fill").font(.headline).foregroundStyle(Color.accentColor)
                        if let e = api.planExpires { Text("Runs until \(e.prefix(10)). It extends by itself each time Apple renews it.").font(.footnote).foregroundStyle(.secondary) }
                    }.padding().frame(maxWidth: .infinity, alignment: .leading).overlay(Rectangle().stroke(Color.accentColor))
                }

                if let p = store.product {
                    VStack(alignment: .leading, spacing: 4) {
                        Text(p.displayName).font(.headline)
                        Text("\(p.displayPrice) per month").font(.title2.bold())
                        Text("Billed to your Apple ID every month until you cancel.").font(.footnote).foregroundStyle(.secondary)
                    }
                    Button { Task { await store.buy() } } label: {
                        HStack { if store.busy { ProgressView().tint(.white) }; Text(api.paidPlus ? "Extend with Apple" : "Subscribe").bold() }
                            .frame(maxWidth: .infinity, minHeight: 52).background(Theme.blue, in: Capsule()).foregroundStyle(.white)
                    }.disabled(store.busy)
                } else if store.message.isEmpty {
                    ProgressView()
                }

                if !store.message.isEmpty { Text(store.message).font(.footnote).foregroundStyle(store.failed ? .red : .primary) }

                Button("Redeem a code") { redeem = true }.font(.subheadline.weight(.semibold))
                Button("Restore purchases") { Task { await store.restore() } }.font(.subheadline).disabled(store.busy)
                Button { openURL(URL(string: "https://apps.apple.com/account/subscriptions")!) } label: {
                    Text("Manage or cancel subscription").font(.body.weight(.heavy)).frame(maxWidth: .infinity, minHeight: 48)
                        .overlay(Capsule().stroke(Theme.text, lineWidth: 2)).foregroundStyle(Theme.text)
                }

                Text("Payment is charged to your Apple ID at confirmation of purchase. The subscription renews automatically each month unless it is canceled at least 24 hours before the end of the current period. You can manage or cancel it in Settings, your name, Subscriptions. Prices include any taxes Apple applies in your country.")
                    .font(.caption).foregroundStyle(.secondary)
                HStack(spacing: 18) {
                    Link("Terms of Use", destination: URL(string: "https://www.apple.com/legal/internet-services/itunes/dev/stdeula/")!)
                    Link("Privacy Policy", destination: api.url("legal.php"))
                }.font(.footnote)
            }
            .padding(20)
        }
        .background(Theme.bg.ignoresSafeArea())
        .navigationBarTitleDisplayMode(.inline)
        .offerCodeRedemption(isPresented: $redeem) { _ in Task { await store.syncEntitlements() } }
        .task { if store.product == nil { await store.loadProduct() } }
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
