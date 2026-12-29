import SwiftUI

/// First sign-in: SIPO's welcome steps (name, country), the tour, and adding the first pet, all inside the app.
/// It ends when the person leaves those pages (or taps Skip), and never lands on Billing.
struct OnboardingView: View {
    @EnvironmentObject var api: API
    @State private var loading = true
    @State private var path = "welcome.php"
    private let steps: Set<String> = ["welcome", "tour", "si-chat", "pet-register"]   // URL.pageName

    var body: some View {
        ZStack(alignment: .topTrailing) {
            WebContainer(url: api.url("welcome.php"), loading: $loading, onPath: { p in
                path = p
                if let u = URL(string: p), !steps.contains(u.pageName) { finish() }
            })
            .ignoresSafeArea(edges: .bottom)
            if loading { PawLoading().transition(.opacity) }
            if path.hasPrefix("si-chat") || path.hasPrefix("tour") {
                Button("Skip for now") { finish() }
                    .font(.footnote.weight(.heavy))
                    .padding(.horizontal, 14).frame(minHeight: 44)
                    .background(Theme.panel, in: Capsule())
                    .overlay(Capsule().stroke(Theme.text, lineWidth: 2))
                    .foregroundStyle(Theme.text)
                    .padding(.trailing, 14).padding(.top, 6)
            }
        }
        .animation(.easeOut(duration: 0.2), value: loading)
        .background(Theme.bg.ignoresSafeArea())
    }

    private func finish() {
        api.leftOnboarding = true
        Task { _ = try? await api.loadMe(); api.onboarded = true }
    }
}
