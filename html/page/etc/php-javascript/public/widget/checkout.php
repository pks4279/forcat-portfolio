<!DOCTYPE html>
<html lang="ko">
  <head>
    <meta charset="utf-8" />
    <link rel="icon" href="https://static.toss.im/icons/png/4x/icon-toss-logo.png" />
    <link rel="stylesheet" href="/static/css/paystyle.css">
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>프로젝트 결제 샘플</title>
    <!-- SDK 추가 -->
    <script src="https://js.tosspayments.com/v2/standard"></script>
  </head>

  <body>
    <!-- 주문서 영역 -->
    <div class="wrapper">
      <div class="box_section" style="padding: 40px 30px 50px 30px; margin-top: 30px; margin-bottom: 50px">
        <!-- 결제 UI -->
        <div id="payment-method"></div>
        <!-- 이용약관 UI -->
        <div id="agreement"></div>
        <!-- 쿠폰 체크박스 -->
        <div style="padding-left: 30px">
          <div class="checkable typography--p">
            <label for="coupon-box" class="checkable__label typography--regular"
              ><input id="coupon-box" class="checkable__input" type="checkbox" aria-checked="true" /><span class="checkable__label-text">5,000원 쿠폰 적용</span></label
            >
          </div>
        </div>
        <!-- 결제하기 버튼 -->
        <button class="button-pay" id="payment-button" style="margin-top: 30px">결제하기</button>
      </div>
    </div>

    <script>
      main();

      async function main() {
        const button = document.getElementById("payment-button");
        const coupon = document.getElementById("coupon-box");

        // 상품명, 가격 등 동적 데이터
        const productName = "로얄캐닌 캣 헤어볼 케어 4kg 헤어볼 배출촉진";  // 서버에서 받아온 값으로 대체
        const originalAmount = 62000;  // 서버에서 받아온 값으로 대체
        
        // 결제 금액
        const amount = {
          currency: "KRW",
          value: originalAmount,
        };

        // ------  결제위젯 초기화 ------
        const clientKey = "test_gck_docs_Ovk5rk1EwkEbP0W43n07xlzm";
        const customerKey = generateRandomString();
        const tossPayments = TossPayments(clientKey);
        
        // 위젯 설정
        const widgets = tossPayments.widgets({
          customerKey,
        });

        // 주문서의 결제 금액 설정
        await widgets.setAmount(amount);

        await Promise.all([
          // 결제 UI 렌더링
          widgets.renderPaymentMethods({
            selector: "#payment-method",
            variantKey: "DEFAULT",
          }),
          // 이용약관 UI 렌더링
          widgets.renderAgreement({
            selector: "#agreement",
            variantKey: "AGREEMENT",
          }),
        ]);

        // 결제 금액이 변경되었을 경우 처리
        coupon.addEventListener("change", async function () {
          if (coupon.checked) {
            await widgets.setAmount({
              currency: "KRW",
              value: amount.value - 5000,
            });
          } else {
            await widgets.setAmount({
              currency: "KRW",
              value: amount.value,
            });
          }
        });

        // '결제하기' 버튼 클릭 시 결제창 띄우기
        button.addEventListener("click", async function () {
          // 실제 서버에 주문 정보를 저장한 후 진행해야 합니다.
          await widgets.requestPayment({
            orderId: generateRandomString(),
            orderName: productName,  // 서버에서 받아온 상품명을 사용
            successUrl: window.location.origin + "/public/widget/success.php",
            failUrl: window.location.origin + "/public/fail.php",
            customerEmail: "customer123@gmail.com",
            customerName: "김토스",
          });
        });
      }

      // 결제창만 연동하기 버튼
      document.getElementById("payment-window-button").addEventListener("click", () => {
        location.href = "/public/payment/checkout.php";
      });

      // 브랜드페이만 연동하기 버튼
      document.getElementById("brandpay-button").addEventListener("click", () => {
        location.href = "/public/brandpay/checkout.php";
      });

      // 랜덤 문자열 생성 (주문 ID나 고객 Key 등)
      function generateRandomString() {
        return window.btoa(Math.random()).slice(0, 20);
      }
    </script>
  </body>
</html>
